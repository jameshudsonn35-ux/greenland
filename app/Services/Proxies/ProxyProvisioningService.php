<?php

namespace App\Services\Proxies;

use App\Enums\ProxyDeliveryState;
use App\Enums\ProxyEventSource;
use App\Enums\ProxyEventType;
use App\Enums\ProxyOrderStatus;
use App\Enums\ProxyProvisionOutcome;
use App\Enums\ProxyRefundState;
use App\Models\ProxyCredential;
use App\Models\ProxyOrder;
use App\Models\ProxyOrderEvent;
use App\Services\Providers\Proxies\Data\ProxyProvisionRequest;
use App\Services\Providers\Proxies\Data\ProxyProvisionResult;
use App\Services\Providers\Proxies\ProxyProviderManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns a paid, pending proxy order into a working proxy: claim -> call the provider ONCE -> record the outcome.
 * Never retries a provider call. An unclear outcome goes to NeedsReview, never to failover.
 */
final class ProxyProvisioningService
{
    public function __construct(
        private readonly ProxyProviderManager $providers,
        private readonly ProxyTransitionService $transitions,
        private readonly ProxySettlementService $settlements,
    ) {}

    public function provision(ProxyOrder $order): ProxyOrder
    {
        $order = $order->fresh() ?? $order;

        if ($order->status !== ProxyOrderStatus::Pending) {
            return $order; // already handled (duplicate job)
        }

        // Fail fast BEFORE claiming: a misconfigured API leaves the order pending so a retry can succeed later.
        $provider = $this->providers->for($order->provider_api);

        $claimed = $this->claim($order);

        if ($claimed === null) {
            return $order->fresh() ?? $order;
        }

        $request = $this->buildRequest($claimed);

        ProxyOrderEvent::record($claimed, ProxyEventType::ProviderRequestSent, [
            'metadata' => ['api' => $claimed->provider_api, 'quantity' => (string) $claimed->quantity],
        ]);

        try {
            $result = $provider->provision($request);
        } catch (Throwable $e) {
            Log::warning('Proxy adapter threw during provisioning', ['order' => $claimed->reference, 'exception' => $e::class]);
            $result = ProxyProvisionResult::ambiguous('adapter_exception');
        }

        return match ($result->outcome) {
            ProxyProvisionOutcome::Allocated => $this->activate($claimed, $result),
            ProxyProvisionOutcome::Ambiguous => $this->flagForReview($claimed, $result->errorCode ?? 'ambiguous_response', $result->rawStatus),
            default => $this->fail($claimed, $result),
        };
    }

    /** Orders left in Provisioning too long (a worker died mid-call) go to manual review. Returns how many. */
    public function flagStuck(?int $minutes = null): int
    {
        $minutes ??= max(1, (int) config('proxies.provisioning_stuck_minutes', 10));
        $count = 0;

        ProxyOrder::query()
            ->where('status', ProxyOrderStatus::Provisioning->value)
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->lazyById(100)
            ->each(function (ProxyOrder $order) use (&$count): void {
                $this->transitions->transition($order, ProxyOrderStatus::NeedsReview, [
                    'source' => ProxyEventSource::System,
                    'reason_code' => 'provisioning_timeout',
                    'only_from' => [ProxyOrderStatus::Provisioning],
                    'attributes' => ['failure_code' => 'provisioning_timeout'],
                ]);
                $count++;
            });

        return $count;
    }

    /** Deterministic, alphanumeric-only password so ops can recover the login after a crash (no underscores or hyphens: providers append targeting to the password). */
    public static function derivePassword(string $orderReference): string
    {
        return substr(hash_hmac('sha256', 'proxy-password|'.$orderReference, (string) config('app.key')), 0, 24);
    }

    public static function deriveUsername(string $orderReference): string
    {
        return 'gl'.Str::lower((string) preg_replace('/[^A-Za-z0-9]/', '', $orderReference));
    }

    /** Only one worker can win this: the row is locked and must still be Pending. */
    private function claim(ProxyOrder $order): ?ProxyOrder
    {
        return DB::transaction(function () use ($order): ?ProxyOrder {
            $locked = ProxyOrder::query()->lockForUpdate()->find($order->getKey());

            if ($locked === null || $locked->status !== ProxyOrderStatus::Pending) {
                return null;
            }

            return $this->transitions->transition($locked, ProxyOrderStatus::Provisioning, [
                'source' => ProxyEventSource::System,
                'reason_code' => 'provisioning_started',
            ]);
        });
    }

    private function buildRequest(ProxyOrder $order): ProxyProvisionRequest
    {
        $order->loadMissing(['product', 'country']);

        return new ProxyProvisionRequest(
            idempotencyKey: $order->idempotency_key,
            orderReference: $order->reference,
            providerSku: $order->product->provider_sku,
            proxyType: $order->proxy_type,
            pricingModel: $order->pricing_model,
            quantity: (string) $order->quantity,
            bytesPerGb: (int) $order->product->bytes_per_gb,
            countryIso2: $order->country?->iso2,
            termDays: $order->term_days,
            username: self::deriveUsername($order->reference),
            password: self::derivePassword($order->reference),
        );
    }

    private function activate(ProxyOrder $order, ProxyProvisionResult $result): ProxyOrder
    {
        $expiresAt = $result->expiresAt ?? ($order->term_days !== null ? now()->addDays($order->term_days) : null);

        $attributes = array_filter([
            'provider_user_ref' => $result->providerUserRef,
            'provider_order_ref' => $result->providerOrderRef,
            'provider_cost' => $result->providerCost,
            'provider_cost_currency' => $result->providerCurrency,
        ], fn ($value) => $value !== null);

        try {
            $active = DB::transaction(function () use ($order, $result, $expiresAt, $attributes): ProxyOrder {
                foreach ($result->credentials as $credential) {
                    ProxyCredential::create([
                        'proxy_order_id' => $order->getKey(),
                        'label' => $credential->label,
                        'protocol' => $credential->protocol,
                        'host' => $credential->host,
                        'port' => $credential->port,
                        'ip_address_masked' => $credential->ipAddressMasked,
                        'credentials' => $credential->secretPayload(), // encrypted by the model cast
                        'expires_at' => $expiresAt,
                    ]);
                }

                $active = $this->transitions->transition($order, ProxyOrderStatus::Active, [
                    'source' => ProxyEventSource::System,
                    'provider_raw_status' => $result->rawStatus,
                    'reason_code' => 'provisioned',
                    'attributes' => [
                        ...$attributes,
                        'expires_at' => $expiresAt,
                        'delivery_state' => ProxyDeliveryState::Delivered,
                        'credentials_delivered_at' => now(),
                        'next_usage_sync_at' => now()->addMinutes((int) config('proxies.usage_sync_interval_minutes', 15)),
                    ],
                ]);

                ProxyOrderEvent::record($active, ProxyEventType::CredentialsDelivered, [
                    'metadata' => ['credential_count' => count($result->credentials)],
                ]);

                return $active;
            });
        } catch (Throwable $e) {
            // The provider created it but we could not save it. Keep the provider references for ops.
            Log::critical('Proxy provisioned at provider but not saved locally', ['order' => $order->reference, 'exception' => $e::class]);

            return $this->flagForReview($order->fresh() ?? $order, 'persist_failed_after_allocation', $result->rawStatus, $attributes);
        }

        $this->settlements->settleDelivered($active);

        return $active;
    }

    /** @param array<string, mixed> $attributes */
    private function flagForReview(ProxyOrder $order, string $code, ?string $rawStatus, array $attributes = []): ProxyOrder
    {
        return $this->transitions->transition($order, ProxyOrderStatus::NeedsReview, [
            'source' => ProxyEventSource::System,
            'reason_code' => $code,
            'provider_raw_status' => $rawStatus,
            'attributes' => [...$attributes, 'failure_code' => $code],
        ]);
    }

    private function fail(ProxyOrder $order, ProxyProvisionResult $result): ProxyOrder
    {
        $requestRefund = $order->refund_state === ProxyRefundState::NotApplicable;

        $failed = $this->transitions->transition($order, ProxyOrderStatus::Failed, [
            'source' => ProxyEventSource::System,
            'reason_code' => $result->errorCode,
            'provider_raw_status' => $result->rawStatus,
            'metadata' => ['outcome' => $result->outcome->value],
            'attributes' => array_filter([
                'failure_code' => $result->errorCode ?? $result->outcome->value,
                'refund_state' => $requestRefund ? ProxyRefundState::Pending : null,
            ]),
        ]);

        if ($requestRefund) {
            ProxyOrderEvent::record($failed, ProxyEventType::RefundRequested, ['reason_code' => $result->errorCode]);
            $this->settlements->refundFailed($failed);
        }

        if (in_array($result->outcome, [ProxyProvisionOutcome::NoStock, ProxyProvisionOutcome::InsufficientProviderBalance], true)) {
            Log::warning('Proxy provider cannot fulfil orders (top up stock or balance)', [
                'api' => $order->provider_api,
                'outcome' => $result->outcome->value,
            ]);
        }

        return $failed;
    }
}
