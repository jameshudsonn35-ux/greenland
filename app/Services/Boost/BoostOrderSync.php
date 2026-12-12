<?php

namespace App\Services\Boost;

use App\Jobs\Boost\SubmitBoostOrder;
use App\Services\Boost\Data\ProviderOrderStatus;
use App\Services\Boost\Data\ProviderPhase;
use App\Support\Boost\BoostStates;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** The polling loop run by boost:sync-orders. Safe to run often: every step checks state before it acts. */
final class BoostOrderSync
{
    public function __construct(private readonly BoostProviderManager $providers, private readonly BoostSettlement $settlement) {}

    /** @return array<string, int> */
    public function run(int $budgetSeconds = 50): array
    {
        $start = microtime(true);
        $stats = ['polled' => 0, 'errors' => 0, 'flagged' => 0, 'redispatched' => 0, 'refills' => 0];

        $stats['flagged'] += $this->flagStuck();
        $stats['redispatched'] += $this->redispatchLost();
        $this->poll($start, $budgetSeconds, $stats);
        $stats['refills'] += $this->pollRefills($start, $budgetSeconds);

        return $stats;
    }

    /** @param array<string, int> $stats */
    private function poll(float $start, int $budget, array &$stats): void
    {
        $rows = DB::table('provider_order_attempts as a')
            ->join('order_items as i', 'i.id', '=', 'a.order_item_id')
            ->join('orders as o', 'o.id', '=', 'i.order_id')
            ->join('providers as p', 'p.id', '=', 'a.provider_id')
            ->whereIn('a.state', BoostStates::POLLED)->whereNotNull('a.provider_order_reference')
            ->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)->whereNotIn('o.status', BoostStates::ORDER_FINAL)
            ->orderByRaw('a.last_polled_at is null desc')->orderBy('a.last_polled_at')->limit(500)
            ->get(['a.id', 'a.order_item_id', 'a.provider_order_reference', 'a.submitted_at', 'a.last_polled_at', 'p.slug as provider_slug', 'i.quantity', 'o.id as order_id', 'o.order_number', 'o.buyer_id'])
            ->filter(fn ($r) => $this->due($r));

        foreach ($rows->groupBy('provider_slug') as $slug => $group) {
            try {
                $provider = $this->providers->provider((string) $slug);
            } catch (BoostProviderException) {
                $stats['errors']++;

                continue;
            }

            foreach ($group->chunk((int) config('boost.max_status_batch', 100)) as $chunk) {
                if (microtime(true) - $start > $budget) {
                    return;
                }

                try {
                    $statuses = $provider->statuses($chunk->pluck('provider_order_reference')->map(fn ($r) => (string) $r)->all());
                } catch (BoostProviderException $e) {
                    $stats['errors']++;
                    Log::warning('boost: status poll failed', ['provider' => $slug, 'kind' => $e->kind]);

                    continue;
                }

                foreach ($chunk as $row) {
                    try {
                        $this->apply($row, $statuses[(string) $row->provider_order_reference] ?? null);
                        $stats['polled']++;
                    } catch (Throwable $e) {
                        report($e); // e.g. settlement failed: nothing changed, so the next poll retries
                        $stats['errors']++;
                    }
                }
            }
        }
    }

    private function due(object $row): bool
    {
        if ($row->last_polled_at === null) {
            return true;
        }

        $age = $row->submitted_at ? Carbon::parse($row->submitted_at)->diffInMinutes(now(), true) : 0;
        $every = 1800;

        foreach ((array) config('boost.poll', []) as $rule) {
            if ($age <= (int) $rule['age_minutes']) {
                $every = (int) $rule['every_seconds'];

                break;
            }
        }

        return Carbon::parse($row->last_polled_at)->addSeconds($every)->lte(now());
    }

    private function apply(object $row, ?ProviderOrderStatus $status): void
    {
        DB::table('provider_order_attempts')->where('id', $row->id)->update(['last_polled_at' => now()]);

        if ($status === null || $status->phase === ProviderPhase::Unknown) {
            $this->unrecognised($row, $status);

            return;
        }

        Cache::forget("boost:unrec:{$row->id}");
        $quantity = (int) $row->quantity;
        $remains = $status->remains;

        match ($status->phase) {
            ProviderPhase::Pending, ProviderPhase::InProgress => DB::table('provider_order_attempts')->where('id', $row->id)->update([
                'state' => $status->phase === ProviderPhase::Pending ? BoostStates::A_PENDING : BoostStates::A_PROCESSING,
                'raw_status' => $status->raw, 'quantity_delivered' => $remains !== null ? max(0, $quantity - $remains) : null, 'updated_at' => now(),
            ]),
            ProviderPhase::Completed => $this->settlement->finalise((int) $row->order_id, $remains !== null ? max(0, $quantity - $remains) : $quantity, 'provider_completed', $status),
            ProviderPhase::Failed => $this->settlement->finalise((int) $row->order_id, $remains !== null ? max(0, $quantity - $remains) : 0, 'provider_failed', $status),
            ProviderPhase::Partial, ProviderPhase::Canceled => $remains === null
                ? $this->review($row, 'no_remains')
                : $this->settlement->finalise((int) $row->order_id, max(0, $quantity - $remains), $status->phase === ProviderPhase::Partial ? 'provider_partial' : 'provider_canceled', $status),
            default => null,
        };
    }

    private function unrecognised(object $row, ?ProviderOrderStatus $status): void
    {
        $key = "boost:unrec:{$row->id}";
        $count = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $count, now()->addDay());

        if ($count >= max(1, (int) config('boost.limits.unrecognised_polls', 5))) {
            Cache::forget($key);
            $this->review($row, $status === null ? 'not_found' : 'unknown_status');
        }
    }

    private function review(object $row, string $code): void
    {
        DB::table('provider_order_attempts')->where('id', $row->id)->update(['state' => BoostStates::A_REVIEW, 'safe_error_code' => $code, 'updated_at' => now()]);
        Log::error('boost: order needs staff review', ['order' => $row->order_number, 'attempt_id' => $row->id, 'reason' => $code]);
        OrderTransitions::record((int) $row->order_id, BoostStates::ORDER_IN_PROGRESS, BoostStates::ORDER_IN_PROGRESS, 'system', null, 'boost_needs_review', ['reason' => $code]);
        BoostNotifier::send((int) $row->buyer_id, 'review', (string) $row->order_number, __('We are checking your order'), __('We are confirming this order with our provider. You do not need to do anything. You will be notified.'));
    }

    /** An attempt left "queued" means a crash around the provider call. It may or may not exist there, so a human decides. */
    private function flagStuck(): int
    {
        $minutes = max(1, (int) config('boost.limits.ambiguous_after_minutes', 5));
        $rows = DB::table('provider_order_attempts as a')->join('order_items as i', 'i.id', '=', 'a.order_item_id')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('a.state', BoostStates::A_QUEUED)->where('a.created_at', '<', now()->subMinutes($minutes))
            ->get(['a.id', 'o.id as order_id', 'o.order_number', 'o.buyer_id']);

        foreach ($rows as $row) {
            DB::table('provider_order_attempts')->where('id', $row->id)->update(['state' => BoostStates::A_UNKNOWN, 'safe_error_code' => 'stuck_queued', 'updated_at' => now()]);
            Log::error('boost: attempt stuck in queued, staff review needed', ['order' => $row->order_number, 'attempt_id' => $row->id]);
            BoostNotifier::send((int) $row->buyer_id, 'review', (string) $row->order_number, __('We are checking your order'), __('We are confirming this order with our provider. You do not need to do anything. You will be notified.'));
        }

        return $rows->count();
    }

    /** A paid order with no live attempt (a lost queue job) is submitted again. submit() re-checks everything. */
    private function redispatchLost(): int
    {
        $ids = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)->where('o.payment_state', BoostStates::PAYMENT_PAID)
            ->whereNotIn('o.status', BoostStates::ORDER_FINAL)->where('o.updated_at', '<', now()->subMinute())
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('provider_order_attempts as a')->whereColumn('a.order_item_id', 'i.id')->where('a.state', '!=', BoostStates::A_FAILED))
            ->limit(100)->pluck('i.id');

        foreach ($ids as $id) {
            SubmitBoostOrder::dispatch((int) $id);
        }

        return $ids->count();
    }

    private function pollRefills(float $start, int $budget): int
    {
        $rows = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->join('provider_order_attempts as a', fn ($j) => $j->on('a.order_item_id', '=', 'i.id')->whereIn('a.state', [BoostStates::A_FULFILLED, BoostStates::A_PARTIAL]))
            ->join('providers as p', 'p.id', '=', 'a.provider_id')
            ->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)->where('i.options', 'like', '%"status":"pending"%')
            ->limit(100)->get(['i.id as item_id', 'i.options', 'o.order_number', 'o.buyer_id', 'p.slug as provider_slug']);

        $done = 0;

        foreach ($rows as $row) {
            if (microtime(true) - $start > $budget) {
                break;
            }

            $options = JsonColumn::decode($row->options);
            $changed = false;

            try {
                $provider = $this->providers->provider((string) $row->provider_slug);

                foreach ((array) ($options['refills'] ?? []) as $i => $refill) {
                    if (($refill['status'] ?? '') !== 'pending') {
                        continue;
                    }

                    $expired = Carbon::parse((string) $refill['requested_at'])->lt(now()->subDays(7));
                    $raw = strtolower((string) $provider->refillStatus((string) $refill['id']));
                    $state = match (true) {
                        str_contains($raw, 'complet') => 'completed',
                        str_contains($raw, 'reject') || str_contains($raw, 'cancel') || str_contains($raw, 'fail') || str_contains($raw, 'error') => 'rejected',
                        $expired => 'expired',
                        default => 'pending',
                    };

                    if ($state !== 'pending') {
                        $options['refills'][$i]['status'] = $state;
                        $changed = true;
                        $done++;

                        if ($state === 'completed') {
                            BoostNotifier::send((int) $row->buyer_id, 'refill', (string) $row->order_number, __('Refill completed'), __('The refill for your order is complete.'));
                        }
                    }
                }
            } catch (BoostProviderException) {
                continue;
            }

            if ($changed) {
                DB::table('order_items')->where('id', $row->item_id)->update(['options' => json_encode($options, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            }
        }

        return $done;
    }
}