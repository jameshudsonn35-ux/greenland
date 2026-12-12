<?php

namespace App\Services\Boost;

use App\Services\Boost\Data\PlaceOrderRequest;
use App\Services\Boost\Data\PlaceOrderResult;
use App\Services\Boost\Data\PlaceOutcome;
use App\Support\Boost\BoostStates;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends a paid order to a provider, exactly once. A rejection moves to the next provider; a timeout or unclear answer
 * stops here as "unknown" for staff review. It is never retried and never refunded automatically.
 */
final class BoostFulfilment
{
    public function __construct(
        private readonly BoostRouter $router,
        private readonly BoostProviderManager $providers,
        private readonly BoostSettlement $settlement,
    ) {}

    public function submit(int $itemId): void
    {
        $lock = Cache::lock("boost:submit:{$itemId}", 120);

        if (! $lock->get()) {
            return;
        }

        try {
            $limit = max(1, (int) config('boost.limits.failover_attempts', 3));

            for ($i = 0; $i < $limit; $i++) {
                $step = $this->prepare($itemId, $limit);

                if ($step === null) {
                    return;
                }

                if ($step === 'exhausted') {
                    $this->settlement->refundUnfulfilled($itemId, 'no_provider');

                    return;
                }

                if (! $this->attempt($step)) {
                    return;
                }
            }

            $this->settlement->refundUnfulfilled($itemId, 'no_provider');
        } finally {
            $lock->release();
        }
    }

    /** @return array<string, mixed>|string|null null = nothing to do, 'exhausted' = no provider left */
    private function prepare(int $itemId, int $limit): array|string|null
    {
        return DB::transaction(function () use ($itemId, $limit) {
            $item = DB::table('order_items')->where('id', $itemId)->lockForUpdate()->first();

            if (! $item || $item->fulfillment_mode !== BoostStates::FULFILLMENT_MODE) {
                return null;
            }

            $order = DB::table('orders')->where('id', $item->order_id)->lockForUpdate()->first();

            if (! $order || $order->payment_state !== BoostStates::PAYMENT_PAID || in_array($order->status, BoostStates::ORDER_FINAL, true)) {
                return null;
            }

            $attempts = DB::table('provider_order_attempts')->where('order_item_id', $itemId)->get();

            if ($attempts->contains(fn ($a) => $a->state !== BoostStates::A_FAILED)) {
                return null; // already submitted, in review or finished
            }

            if ($attempts->count() >= $limit) {
                return 'exhausted';
            }

            $tried = $attempts->pluck('provider_service_mapping_id')->filter()->map(fn ($v) => (int) $v)->all();
            $mappings = $this->router->mappings((int) $item->boost_service_id, (string) $item->currency_code, $tried, (int) $item->quantity);

            if ($mappings === []) {
                return 'exhausted';
            }

            $mapping = $mappings[0];
            $number = $attempts->count() + 1;
            $attemptId = (int) DB::table('provider_order_attempts')->insertGetId([
                'order_item_id' => $itemId, 'provider_id' => $mapping->provider_id, 'provider_service_mapping_id' => $mapping->id,
                'attempt_no' => $number, 'request_idempotency_key' => "boost-{$itemId}-{$number}", 'state' => BoostStates::A_QUEUED,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return ['attempt_id' => $attemptId, 'item' => $item, 'order' => $order, 'mapping' => $mapping];
        });
    }

    /** @param array<string, mixed> $step @return bool true = rejected, try the next provider */
    private function attempt(array $step): bool
    {
        ['attempt_id' => $attemptId, 'item' => $item, 'order' => $order, 'mapping' => $mapping] = $step;

        try {
            $result = $this->providers->provider($mapping->provider_slug)
                ->placeOrder(new PlaceOrderRequest((string) $mapping->provider_product_code, (string) $item->target, (int) $item->quantity));
        } catch (BoostProviderException $e) {
            $result = $e->orderDoesNotExist() ? PlaceOrderResult::rejected($e->getMessage()) : PlaceOrderResult::ambiguous($e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $result = PlaceOrderResult::ambiguous('Unexpected error while submitting.');
        }

        if ($result->outcome === PlaceOutcome::Accepted) {
            try {
                DB::transaction(function () use ($attemptId, $item, $order, $mapping, $result): void {
                    DB::table('provider_order_attempts')->where('id', $attemptId)->update([
                        'state' => BoostStates::A_SUBMITTED, 'provider_order_reference' => $result->providerOrderId,
                        'raw_status' => 'submitted', 'submitted_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::table('order_items')->where('id', $item->id)->update(['provider_service_mapping_id' => $mapping->id, 'updated_at' => now()]);
                    DB::table('orders')->where('id', $order->id)->update([
                        'status' => BoostStates::ORDER_IN_PROGRESS, 'fulfillment_state' => BoostStates::FULFILLMENT_IN_PROGRESS,
                        'row_version' => DB::raw('row_version + 1'), 'updated_at' => now(),
                    ]);
                });
            } catch (QueryException $e) {
                $this->flag($attemptId, $order, 'duplicate_reference', 'The provider returned an order id we already hold.');

                return false;
            }

            OrderTransitions::record((int) $order->id, (string) $order->status, BoostStates::ORDER_IN_PROGRESS, 'system', null, 'boost_submitted', ['provider' => $mapping->provider_slug]);
            BoostNotifier::send((int) $order->buyer_id, 'submitted', (string) $order->order_number, __('Order on its way'), __('Your order was accepted and delivery has started.'));

            return false;
        }

        if ($result->outcome === PlaceOutcome::Rejected) {
            DB::table('provider_order_attempts')->where('id', $attemptId)->update(['state' => BoostStates::A_FAILED, 'safe_error_code' => 'rejected', 'updated_at' => now()]);
            Log::warning('boost: provider rejected an order', ['order' => $order->order_number, 'provider' => $mapping->provider_slug, 'message' => $result->message]);
            OrderTransitions::record((int) $order->id, (string) $order->status, (string) $order->status, 'system', null, 'boost_retry_next_provider', ['provider' => $mapping->provider_slug]);

            return true;
        }

        $this->flag($attemptId, $order, 'ambiguous', (string) $result->message);

        return false;
    }

    /** The outcome is unknown: hold everything and ask staff. */
    private function flag(int $attemptId, object $order, string $code, string $message): void
    {
        DB::table('provider_order_attempts')->where('id', $attemptId)->update(['state' => BoostStates::A_UNKNOWN, 'safe_error_code' => $code, 'updated_at' => now()]);
        Log::error('boost: order outcome unknown, staff review needed', ['order' => $order->order_number, 'attempt_id' => $attemptId, 'message' => $message]);
        OrderTransitions::record((int) $order->id, (string) $order->status, (string) $order->status, 'system', null, 'boost_needs_review');
        BoostNotifier::send((int) $order->buyer_id, 'review', (string) $order->order_number, __('We are checking your order'), __('We are confirming this order with our provider. You do not need to do anything. You will be notified.'));
    }
}
