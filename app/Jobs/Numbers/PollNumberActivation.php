<?php

namespace App\Jobs\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventSource;
use App\Enums\NumberMessageSource;
use App\Exceptions\InvalidNumberTransitionException;
use App\Exceptions\NumberProviderException;
use App\Models\NumberActivation;
use App\Services\Numbers\NumberMessageRecorder;
use App\Services\Numbers\NumberSettlementService;
use App\Services\Numbers\NumberTransitionService;
use App\Services\Providers\Numbers\NumberProviderManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Read-only polling of the provider. This is the only thing that talks to the provider after ordering. */
class PollNumberActivation implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 45;

    public function __construct(public int $activationId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('number-poll:'.$this->activationId))->expireAfter(90)->dontRelease()];
    }

    public function handle(
        NumberProviderManager $providers,
        NumberMessageRecorder $recorder,
        NumberTransitionService $transitions,
        NumberSettlementService $settlement,
    ): void {
        $a = NumberActivation::query()->with('provider')->find($this->activationId);

        if ($a === null || ! $a->status->shouldPoll()) {
            return;
        }

        if ($a->next_poll_at !== null && $a->next_poll_at->isFuture()) {
            return;
        }

        $interval = max(3, (int) config('numbers.poll.interval_seconds', 4));
        $grace = max(0, (int) config('numbers.poll.grace_seconds', 120));
        $pastExpiry = $a->expires_at !== null && $a->expires_at->copy()->addSeconds($grace)->isPast();

        // Money was already taken and the code may have arrived earlier: retry the settlement first.
        if ($a->sms_received_count > 0) {
            $this->settle($a, $settlement);

            return;
        }

        if ($a->provider_activation_ref === null) {
            $this->review($a, $transitions, 'missing_provider_reference');

            return;
        }

        try {
            $status = $providers->for($a->provider)->activationStatus($a->provider_activation_ref);
        } catch (NumberProviderException $e) {
            if ($pastExpiry) {
                $this->review($a, $transitions, 'provider_unreachable_after_expiry');

                return;
            }

            $this->bookkeep($a, null, min(60, max(5, ($a->poll_attempts + 1) * 5)));
            self::dispatch($a->getKey())->delay(now()->addSeconds(min(60, max(5, ($a->poll_attempts + 1) * 5))));

            return;
        }

        foreach ($status->messages as $message) {
            $recorder->recordForActivation($a, NumberMessageSource::Poll, $message->providerMessageRef, $message->sender, $message->body, $message->code, $message->receivedAt);
        }

        $a->refresh();

        if ($a->sms_received_count > 0) {
            $this->settle($a, $settlement);

            return;
        }

        if ($status->safeErrorCode === 'not_found') {
            $this->review($a, $transitions, 'provider_order_not_found');

            return;
        }

        if (in_array($status->activationStatus, [NumberActivationStatus::Expired, NumberActivationStatus::Cancelled], true)) {
            $final = $transitions->transitionActivation($a, $status->activationStatus, [
                'source' => NumberEventSource::Provider,
                'provider_raw_status' => $status->providerRawStatus,
                'reason_code' => 'provider_'.($status->providerRawStatus ?? 'closed'),
            ]);

            $settlement->refundUndelivered(
                $final,
                $status->activationStatus === NumberActivationStatus::Expired ? 'number_expired_no_code' : 'number_cancelled_no_code',
            );

            return;
        }

        // Still waiting. If the provider still says active long after expiry, do not guess: flag it.
        if ($pastExpiry) {
            $this->review($a, $transitions, 'active_past_expiry');

            return;
        }

        $this->bookkeep($a, $status->providerRawStatus, $interval);
        self::dispatch($a->getKey())->delay(now()->addSeconds($interval + 1));
    }

    private function settle(NumberActivation $a, NumberSettlementService $settlement): void
    {
        try {
            $settlement->settleDelivered($a);
        } catch (Throwable $e) {
            report($e);
            $this->review($a, app(NumberTransitionService::class), 'settlement_failed');
        }
    }

    private function bookkeep(NumberActivation $a, ?string $raw, int $nextInSeconds): void
    {
        $values = [
            'last_polled_at' => now(),
            'poll_attempts' => DB::raw('poll_attempts + 1'),
            'next_poll_at' => now()->addSeconds($nextInSeconds),
        ];

        if ($raw !== null) {
            $values['provider_raw_status'] = $raw;
        }

        NumberActivation::query()->whereKey($a->getKey())->update($values);
    }

    private function review(NumberActivation $a, NumberTransitionService $transitions, string $reason): void
    {
        try {
            $transitions->transitionActivation($a->refresh(), NumberActivationStatus::NeedsReview, [
                'source' => NumberEventSource::Poller,
                'reason_code' => $reason,
            ]);
        } catch (InvalidNumberTransitionException) {
            // already in a state that cannot be flagged
        }

        Log::critical('Number order flagged for review. Funds stay held.', ['activation_id' => $a->getKey(), 'reason' => $reason]);
    }
}