<?php

namespace App\Jobs\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberEventSource;
use App\Enums\NumberEventType;
use App\Enums\NumberPurchaseOutcome;
use App\Exceptions\NumberProviderException;
use App\Models\NumberActivation;
use App\Models\NumberActivationEvent;
use App\Models\ProviderOrderAttempt;
use App\Services\Numbers\NumberSettlementService;
use App\Services\Numbers\NumberTransitionService;
use App\Services\Providers\Numbers\Data\NumberPurchaseRequest;
use App\Services\Providers\Numbers\Data\NumberPurchaseResult;
use App\Services\Providers\Numbers\NumberProviderManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the order to the provider exactly once per submission. tries = 1: this job is never retried
 * automatically, because a retry after an unclear result could buy a second number.
 */
class ProvisionNumberActivation implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 90;

    public function __construct(public int $activationId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('number-provision:'.$this->activationId))->expireAfter(180)->dontRelease()];
    }

    public function handle(NumberTransitionService $transitions, NumberProviderManager $providers, NumberSettlementService $settlement): void
    {
        $activation = NumberActivation::query()->find($this->activationId);

        if ($activation === null) {
            return;
        }

        if ($activation->status === NumberActivationStatus::Pending) {
            $transitions->transitionActivation($activation, NumberActivationStatus::Requesting, ['source' => NumberEventSource::System]);
        } elseif ($activation->status !== NumberActivationStatus::Requesting) {
            return;
        }

        $activation = NumberActivation::query()
            ->with(['offer.providerService', 'offer.providerCountry', 'provider', 'numberService', 'country'])
            ->findOrFail($this->activationId);

        $attempt = ProviderOrderAttempt::query()->firstOrCreate(
            ['request_idempotency_key' => $activation->idempotency_key],
            ['order_item_id' => $activation->order_item_id, 'provider_id' => $activation->provider_id, 'attempt_no' => 1, 'state' => 'queued'],
        );

        try {
            $adapter = $providers->for($activation->provider);
        } catch (NumberProviderException $e) {
            // Nothing was sent, so this is a definitive failure.
            $this->fail($activation, $attempt, 'rejected', $e->safeErrorCode);

            return;
        }

        // The provider already accepted an earlier submission (we crashed before recording it): adopt it, never resubmit.
        if ($attempt->provider_order_reference !== null) {
            $this->adopt($activation, $attempt, $adapter->activationStatus($attempt->provider_order_reference));

            return;
        }

        // A previous run died mid-call: outcome unknown.
        if ($attempt->state === 'submitted') {
            $this->ambiguous($activation, $attempt, 'interrupted');

            return;
        }

        $attempt->forceFill(['state' => 'submitted', 'submitted_at' => $attempt->submitted_at ?? now()])->save();
        NumberActivationEvent::record($activation, NumberEventType::ProviderRequestSent, [
            'source' => NumberEventSource::Provider,
            'metadata' => ['attempt_no' => $attempt->attempt_no],
        ]);

        try {
            $result = $adapter->purchaseActivation($this->requestFor($activation));
        } catch (Throwable $e) {
            report($e);
            $result = NumberPurchaseResult::ambiguous('adapter_exception');
        }

        NumberActivationEvent::record($activation, NumberEventType::ProviderResponseReceived, [
            'source' => NumberEventSource::Provider,
            'reason_code' => $result->outcome->value,
        ]);

        match ($result->outcome) {
            NumberPurchaseOutcome::Allocated => $this->allocated($activation, $attempt, $result),
            NumberPurchaseOutcome::Ambiguous => $this->ambiguous($activation, $attempt, $result->safeErrorCode),
            NumberPurchaseOutcome::InsufficientProviderBalance => $this->noProviderBalance($activation, $attempt, $result),
            default => $this->fail($activation, $attempt, $result->outcome->value, $result->safeErrorCode),
        };
    }

    private function requestFor(NumberActivation $a): NumberPurchaseRequest
    {
        $offer = $a->offer;
        $pin = in_array((string) $offer->operator, ['', 'any'], true) ? null : (string) $offer->operator;

        return new NumberPurchaseRequest(
            idempotencyKey: $a->idempotency_key,
            serviceCode: $a->numberService->slug,
            countryCode: $a->country->iso2,
            operator: $pin,
            providerServiceCode: $offer->providerService->provider_service_code,
            providerCountryCode: $offer->providerCountry->provider_country_code,
            providerOperatorCode: $pin,
            maximumProviderCost: (string) ($offer->provider_max_price ?? $offer->provider_cost),
            providerCurrency: $offer->provider_currency,
        );
    }

    private function allocated(NumberActivation $a, ProviderOrderAttempt $attempt, NumberPurchaseResult $result): void
    {
        if ($result->providerReference === null || $result->phoneNumber === null) {
            $this->ambiguous($a, $attempt, 'allocation_incomplete');

            return;
        }

        $expires = $result->expiresAt !== null
            ? CarbonImmutable::instance($result->expiresAt)
            : now()->addSeconds(max(60, (int) $a->offer->activation_ttl_seconds))->toImmutable();

        $this->finish($a, $attempt, $result->providerReference, $result->phoneNumber, $expires, $result->providerRawStatus, $result->providerCost, $result->providerCostCurrency);
    }

    private function adopt(NumberActivation $a, ProviderOrderAttempt $attempt, \App\Services\Providers\Numbers\Data\NumberStatusResult $status): void
    {
        $expires = $status->expiresAt !== null
            ? CarbonImmutable::instance($status->expiresAt)
            : now()->addSeconds(max(60, (int) $a->offer->activation_ttl_seconds))->toImmutable();

        if ($status->phoneNumber === null) {
            $this->review($a, $attempt, 'adopted_without_number');

            return;
        }

        $this->finish($a, $attempt, (string) $attempt->provider_order_reference, $status->phoneNumber, $expires, $status->providerRawStatus, null, null);
    }

    private function finish(NumberActivation $a, ProviderOrderAttempt $attempt, string $ref, string $phone, CarbonImmutable $expires, ?string $raw, ?string $cost, ?string $currency): void
    {
        $attempt->forceFill([
            'state' => 'processing',
            'provider_order_reference' => $ref,
            'raw_status' => $raw,
            'safe_error_code' => null,
        ])->save();

        $attributes = [
            'phone_number' => $phone,
            'provider_activation_ref' => $ref,
            'provider_raw_status' => $raw,
            'expires_at' => $expires,
            'provider_order_attempt_id' => $attempt->getKey(),
            'next_poll_at' => now()->addSeconds((int) config('numbers.poll.interval_seconds', 4)),
        ];

        if ($cost !== null && $currency !== null) {
            $attributes['provider_cost'] = $cost;
            $attributes['provider_cost_currency'] = $currency;
        }

        app(NumberTransitionService::class)->transitionActivation($a, NumberActivationStatus::WaitingForSms, [
            'source' => NumberEventSource::Provider,
            'provider_raw_status' => $raw,
            'attributes' => $attributes,
        ]);

        PollNumberActivation::dispatch($a->getKey())->delay(now()->addSeconds((int) config('numbers.poll.interval_seconds', 4)));
    }

    private function fail(NumberActivation $a, ProviderOrderAttempt $attempt, string $outcome, ?string $code): void
    {
        $attempt->forceFill(['state' => 'failed', 'safe_error_code' => $code])->save();

        $failed = app(NumberTransitionService::class)->transitionActivation($a, NumberActivationStatus::Failed, [
            'source' => NumberEventSource::Provider,
            'reason_code' => $outcome,
            'attributes' => ['failure_code' => substr($code ?? $outcome, 0, 60)],
        ]);

        app(NumberSettlementService::class)->refundUndelivered($failed, 'number_not_allocated');
    }

    private function noProviderBalance(NumberActivation $a, ProviderOrderAttempt $attempt, NumberPurchaseResult $result): void
    {
        Log::critical('Number provider balance is exhausted. Top up the provider account.', ['provider_id' => $a->provider_id]);
        $this->fail($a, $attempt, $result->outcome->value, $result->safeErrorCode);
    }

    /** Outcome unknown. Funds stay held; nothing is refunded and no other provider is tried. */
    private function ambiguous(NumberActivation $a, ProviderOrderAttempt $attempt, ?string $code): void
    {
        $retry = (bool) config("numbers.providers.{$a->provider->slug}.idempotent_retry", false)
            && $attempt->attempt_no < 3
            && $a->requested_at !== null
            && $a->requested_at->greaterThan(now()->subMinutes(25));

        if ($retry) {
            // Same idempotency key: the provider documents that a retry returns the original order.
            $attempt->forceFill(['state' => 'unknown', 'safe_error_code' => $code, 'attempt_no' => $attempt->attempt_no + 1])->save();
            self::dispatch($a->getKey())->delay(now()->addSeconds(20));

            return;
        }

        $this->review($a, $attempt, $code ?? 'unknown');
    }

    private function review(NumberActivation $a, ProviderOrderAttempt $attempt, string $code): void
    {
        $attempt->forceFill(['state' => 'needs_review', 'safe_error_code' => substr($code, 0, 60)])->save();

        app(NumberTransitionService::class)->transitionActivation($a, NumberActivationStatus::NeedsReview, [
            'source' => NumberEventSource::System,
            'reason_code' => 'provider_outcome_unknown',
            'metadata' => ['safe_error_code' => $code],
        ]);

        Log::critical('Number order needs manual review. Funds are held; do not refund until the provider result is checked.', [
            'activation_id' => $a->getKey(),
            'reason' => $code,
        ]);
    }
}