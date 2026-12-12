<?php

namespace App\Services\Bills;

use App\Enums\BillOrderStatus;
use App\Models\BillOrder;
use App\Models\ProviderOrderAttempt;
use App\Services\Providers\Bills\BillPaymentManager;
use App\Services\Providers\Bills\BillPaymentProviderException;
use App\Services\Providers\Bills\BillPaymentUnavailableException;
use App\Services\Providers\Bills\Data\BillProviderTransactionResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class BillOrderProcessor
{
    public function __construct(
        private readonly BillPaymentManager $providers,
        private readonly BillSettlementService $settlement,
    ) {}

    public function process(int $billOrderId): void
    {
        $billOrder = BillOrder::query()
            ->with(['provider', 'providerAccount', 'product', 'order', 'providerOrderAttempt'])
            ->find($billOrderId);

        if ($billOrder === null || $billOrder->status->isTerminal()) {
            return;
        }

        if ($billOrder->status === BillOrderStatus::Pending) {
            $this->submit($billOrder);

            return;
        }

        if ($billOrder->next_check_at !== null && $billOrder->next_check_at->isFuture()) {
            return;
        }

        $this->reconcile($billOrder);
    }

    private function submit(BillOrder $billOrder): void
    {
        $provider = $billOrder->provider;
        $account = $billOrder->providerAccount;
        $product = $billOrder->product;
        $attempt = $billOrder->providerOrderAttempt;

        if ($provider === null || $account === null || $product === null || $attempt === null) {
            $this->fail($billOrder, 'order_configuration_missing', 'The bill payment could not be submitted.');

            return;
        }

        $catalogHash = $billOrder->meta['provider_data_hash'] ?? null;

        if (! $product->is_active
            || ! is_string($catalogHash)
            || ! hash_equals($catalogHash, (string) $product->provider_data_hash)) {
            $this->fail($billOrder, 'provider_product_changed', 'The bill product changed before submission.');

            return;
        }

        if (! $provider->isUsable() || $provider->commercial_approved_at === null) {
            $this->fail($billOrder, 'provider_not_ready', 'The bill payment provider is not available.');

            return;
        }

        try {
            $adapter = $this->providers->adapterFor($provider, $account, $billOrder->service);
        } catch (BillPaymentProviderException $exception) {
            $this->fail($billOrder, $exception->safeErrorCode, 'The bill payment provider is not ready.');

            return;
        } catch (BillPaymentUnavailableException) {
            $this->fail($billOrder, 'provider_not_ready', 'The bill payment provider is not ready.');

            return;
        }

        $prepared = $this->prepareSubmission($billOrder->getKey());

        if ($prepared === null) {
            return;
        }

        [$billOrder, $attempt] = $prepared;

        try {
            $result = $adapter->purchase($account, $billOrder, (string) $attempt->request_idempotency_key);
        } catch (BillPaymentProviderException $exception) {
            if ($exception->outcomeUnknown) {
                $this->markUnknown($billOrder, $attempt, $exception->safeErrorCode);
            } else {
                $this->fail($billOrder, $exception->safeErrorCode, 'The provider rejected the bill payment.');
            }

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->markUnknown($billOrder, $attempt, 'provider_response_uncertain');

            return;
        }

        $this->applyResult($billOrder, $attempt, $result);
    }

    private function reconcile(BillOrder $billOrder): void
    {
        $provider = $billOrder->provider;
        $account = $billOrder->providerAccount;
        $attempt = $billOrder->providerOrderAttempt;

        if ($provider === null || $account === null || $attempt === null) {
            $this->markUnknown($billOrder, $attempt, 'reconciliation_configuration_missing');

            return;
        }

        try {
            $adapter = $this->providers->adapterFor($provider, $account, $billOrder->service);
        } catch (BillPaymentProviderException|BillPaymentUnavailableException $exception) {
            $safeErrorCode = $exception instanceof BillPaymentProviderException
                ? $exception->safeErrorCode
                : 'provider_not_ready';
            $this->markUnknown($billOrder, $attempt, $safeErrorCode);

            return;
        }

        try {
            $result = $adapter->queryTransaction($account, $billOrder);
        } catch (BillPaymentProviderException $exception) {
            $this->markUnknown($billOrder, $attempt, $exception->safeErrorCode);

            return;
        } catch (Throwable $exception) {
            report($exception);
            $this->markUnknown($billOrder, $attempt, 'reconciliation_response_uncertain');

            return;
        }

        $this->applyResult($billOrder, $attempt, $result);
    }

    /** @return array{BillOrder, ProviderOrderAttempt}|null */
    private function prepareSubmission(int $billOrderId): ?array
    {
        return DB::transaction(function () use ($billOrderId): ?array {
            $billOrder = BillOrder::query()->whereKey($billOrderId)->lockForUpdate()->firstOrFail();

            if ($billOrder->status !== BillOrderStatus::Pending) {
                return null;
            }

            $attempt = ProviderOrderAttempt::query()
                ->lockForUpdate()
                ->find($billOrder->provider_order_attempt_id);

            if ($attempt === null || $attempt->state !== 'queued') {
                return null;
            }

            $billOrder->transitionTo(BillOrderStatus::Processing, 'provider_submission_started');
            $billOrder->forceFill(['next_check_at' => now()->addSeconds($this->pollInterval())])->save();
            $attempt->forceFill([
                'state' => 'submitted',
                'submitted_at' => $attempt->submitted_at ?? now(),
            ])->save();

            return [
                $billOrder->refresh(),
                $attempt->refresh(),
            ];
        }, attempts: 3);
    }

    private function applyResult(
        BillOrder $billOrder,
        ProviderOrderAttempt $attempt,
        BillProviderTransactionResult $result,
    ): void {
        if ($this->hasReferenceMismatch($attempt, $result)) {
            $this->markUnknown($billOrder, $attempt, 'provider_reference_mismatch', $result->providerStatus);

            return;
        }

        if ($result->providerReference !== null && strlen($result->providerReference) > 120) {
            $this->markUnknown($billOrder, $attempt, 'provider_reference_invalid', $result->providerStatus);

            return;
        }

        $providerReference = $result->providerReference ?? $attempt->provider_order_reference;

        match ($result->status) {
            BillOrderStatus::Completed => $this->complete($billOrder, $attempt, $result, $providerReference),
            BillOrderStatus::Failed, BillOrderStatus::Reversed => $this->fail(
                $billOrder,
                $result->safeErrorCode ?? $result->status->value,
                $result->safeFailureReason ?? 'The provider did not complete the bill payment.',
                $result,
            ),
            BillOrderStatus::Reconciling => $this->setReconciling($billOrder, $attempt, $result),
            BillOrderStatus::Unknown => $this->markUnknown(
                $billOrder,
                $attempt,
                $result->safeErrorCode ?? 'provider_outcome_unknown',
                $result->providerStatus,
                $result->nextCheckSeconds,
                $result->providerReference,
            ),
            BillOrderStatus::Pending, BillOrderStatus::Processing => $this->setProcessing($billOrder, $attempt, $result),
        };
    }

    private function complete(
        BillOrder $billOrder,
        ProviderOrderAttempt $attempt,
        BillProviderTransactionResult $result,
        ?string $providerReference,
    ): void {
        if ($providerReference === null || trim($providerReference) === '') {
            $this->markUnknown($billOrder, $attempt, 'provider_reference_missing', $result->providerStatus);

            return;
        }

        DB::transaction(function () use ($billOrder, $attempt, $result, $providerReference): void {
            $this->settlement->complete($billOrder);

            BillOrder::query()->whereKey($billOrder->getKey())->update([
                'provider_order_reference' => $providerReference,
                'provider_raw_status' => $this->bounded($result->providerStatus, 120),
                'fulfillment_data' => $result->fulfillmentData,
            ]);

            ProviderOrderAttempt::query()->whereKey($attempt->getKey())->update([
                'provider_order_reference' => $providerReference,
                'raw_status' => $this->bounded($result->providerStatus, 60),
                'state' => 'fulfilled',
                'completed_at' => now(),
                'safe_error_code' => null,
            ]);
        }, attempts: 3);
    }

    private function setProcessing(
        BillOrder $billOrder,
        ProviderOrderAttempt $attempt,
        BillProviderTransactionResult $result,
    ): void {
        DB::transaction(function () use ($billOrder, $attempt, $result): void {
            $billOrder = $this->freshForUpdate($billOrder);

            if ($billOrder->status === BillOrderStatus::Unknown) {
                $billOrder->transitionTo(BillOrderStatus::Reconciling, 'provider_status_pending');
            }

            if ($billOrder->status !== BillOrderStatus::Processing) {
                $billOrder->transitionTo(BillOrderStatus::Processing, 'provider_status_pending');
            }

            $billOrder->forceFill([
                'provider_order_reference' => $result->providerReference ?? $billOrder->provider_order_reference,
                'provider_raw_status' => $this->bounded($result->providerStatus, 120),
                'next_check_at' => now()->addSeconds($this->pollInterval($result->nextCheckSeconds)),
            ])->save();

            $attempt->forceFill([
                'provider_order_reference' => $result->providerReference ?? $attempt->provider_order_reference,
                'raw_status' => $this->bounded($result->providerStatus, 60),
                'state' => $result->status === BillOrderStatus::Pending ? 'pending' : 'processing',
                'last_polled_at' => now(),
            ])->save();
        }, attempts: 3);
    }

    private function setReconciling(
        BillOrder $billOrder,
        ProviderOrderAttempt $attempt,
        BillProviderTransactionResult $result,
    ): void {
        DB::transaction(function () use ($billOrder, $attempt, $result): void {
            $billOrder = $this->freshForUpdate($billOrder);

            if ($billOrder->status !== BillOrderStatus::Reconciling) {
                $billOrder->transitionTo(BillOrderStatus::Reconciling, 'provider_reconciliation_required');
            }

            $billOrder->forceFill([
                'provider_order_reference' => $result->providerReference ?? $billOrder->provider_order_reference,
                'provider_raw_status' => $this->bounded($result->providerStatus, 120),
                'next_check_at' => now()->addSeconds($this->pollInterval($result->nextCheckSeconds)),
            ])->save();

            $attempt->forceFill([
                'provider_order_reference' => $result->providerReference ?? $attempt->provider_order_reference,
                'raw_status' => $this->bounded($result->providerStatus, 60),
                'state' => 'processing',
                'last_polled_at' => now(),
            ])->save();
        }, attempts: 3);
    }

    private function markUnknown(
        BillOrder $billOrder,
        ?ProviderOrderAttempt $attempt,
        string $safeErrorCode,
        ?string $providerStatus = null,
        ?int $nextCheckSeconds = null,
        ?string $providerReference = null,
    ): void {
        $billOrder = DB::transaction(function () use (
            $billOrder,
            $attempt,
            $safeErrorCode,
            $providerStatus,
            $nextCheckSeconds,
            $providerReference,
        ): BillOrder {
            $billOrder = $this->freshForUpdate($billOrder);

            if (in_array($billOrder->status, [BillOrderStatus::Failed, BillOrderStatus::Completed, BillOrderStatus::Reversed], true)) {
                return $billOrder;
            }

            if ($billOrder->status !== BillOrderStatus::Unknown) {
                $billOrder->transitionTo(BillOrderStatus::Unknown, 'provider_outcome_unknown');
            }

            $billOrder->forceFill([
                'provider_order_reference' => $providerReference ?? $billOrder->provider_order_reference,
                'provider_raw_status' => $this->bounded($providerStatus, 120),
                'failure_code' => $this->bounded($safeErrorCode, 60),
                'failure_reason' => 'The provider outcome is being checked.',
                'next_check_at' => now()->addSeconds($this->pollInterval($nextCheckSeconds)),
            ])->save();

            $attempt?->forceFill([
                'provider_order_reference' => $providerReference ?? $attempt->provider_order_reference,
                'raw_status' => $this->bounded($providerStatus, 60),
                'safe_error_code' => $this->bounded($safeErrorCode, 60),
                'state' => 'unknown',
                'last_polled_at' => now(),
            ])->save();

            return $billOrder;
        }, attempts: 3);

        if ($billOrder->status === BillOrderStatus::Unknown) {
            Log::critical('Bill payment outcome is uncertain; funds remain held and no provider failover was attempted.', [
                'bill_order_id' => $billOrder->getKey(),
                'provider_id' => $billOrder->provider_id,
                'safe_error_code' => $safeErrorCode,
            ]);
        }
    }

    private function fail(
        BillOrder $billOrder,
        string $safeErrorCode,
        string $safeFailureReason,
        ?BillProviderTransactionResult $result = null,
    ): void {
        $failedOrder = DB::transaction(function () use ($billOrder, $safeErrorCode, $safeFailureReason, $result): ?BillOrder {
            $billOrder = $this->freshForUpdate($billOrder);

            if (in_array($billOrder->status, [BillOrderStatus::Failed, BillOrderStatus::Completed, BillOrderStatus::Reversed], true)) {
                return null;
            }

            $attempt = ProviderOrderAttempt::query()
                ->lockForUpdate()
                ->find($billOrder->provider_order_attempt_id);
            $billOrder->forceFill([
                'failure_code' => $this->bounded($safeErrorCode, 60),
                'failure_reason' => $this->bounded($safeFailureReason, 255),
                'provider_order_reference' => $result->providerReference ?? $billOrder->provider_order_reference,
                'provider_raw_status' => $this->bounded($result->providerStatus, 120),
            ])->save();
            $billOrder->transitionTo(BillOrderStatus::Failed, 'provider_declined');
            $billOrder->forceFill(['next_check_at' => null])->save();

            $attempt?->forceFill([
                'provider_order_reference' => $result->providerReference ?? $attempt->provider_order_reference,
                'raw_status' => $this->bounded($result->providerStatus, 60),
                'safe_error_code' => $this->bounded($safeErrorCode, 60),
                'state' => 'failed',
                'completed_at' => now(),
            ])->save();

            return $billOrder->refresh();
        }, attempts: 3);

        if ($failedOrder !== null) {
            $this->settlement->refundFailed($failedOrder);
        }
    }

    private function freshForUpdate(BillOrder $billOrder): BillOrder
    {
        return BillOrder::query()->whereKey($billOrder->getKey())->lockForUpdate()->firstOrFail();
    }

    private function hasReferenceMismatch(
        ProviderOrderAttempt $attempt,
        BillProviderTransactionResult $result,
    ): bool {
        return $attempt->provider_order_reference !== null
            && $result->providerReference !== null
            && ! hash_equals($attempt->provider_order_reference, $result->providerReference);
    }

    private function pollInterval(?int $requestedSeconds = null): int
    {
        return max(15, min(3600, $requestedSeconds ?? (int) config('bill-payments.reconciliation_interval_seconds', 60)));
    }

    private function bounded(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr(trim($value), 0, $maxLength);
    }
}
