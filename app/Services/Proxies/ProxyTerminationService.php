<?php

namespace App\Services\Proxies;

use App\Enums\ProxyCredentialStatus;
use App\Enums\ProxyDeliveryState;
use App\Enums\ProxyEventSource;
use App\Enums\ProxyOrderStatus;
use App\Exceptions\InvalidProxyTransitionException;
use App\Models\ProxyCredential;
use App\Models\ProxyOrder;
use App\Services\Providers\Proxies\ProxyProviderException;
use App\Services\Providers\Proxies\ProxyProviderManager;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Ends a proxy order (expired or cancelled): terminates it at the provider, revokes the customer logins,
 * then records the final status. Retryable provider errors are rethrown so the queue retries with backoff.
 * Refunds for cancellations are handled by the finance flow, not here.
 */
final class ProxyTerminationService
{
    public function __construct(
        private readonly ProxyProviderManager $providers,
        private readonly ProxyTransitionService $transitions,
    ) {}

    /** @param array<string, mixed> $context reason_code, actor_type, actor_id, source */
    public function terminate(ProxyOrder $order, ProxyOrderStatus $final, array $context = []): ProxyOrder
    {
        if (! in_array($final, [ProxyOrderStatus::Expired, ProxyOrderStatus::Cancelled], true)) {
            throw new InvalidArgumentException('A proxy order can only end as expired or cancelled.');
        }

        $order = $order->fresh() ?? $order;

        if ($order->status->isTerminal()) {
            return $order; // idempotent
        }

        if (! $order->status->canTransitionTo($final)) {
            throw InvalidProxyTransitionException::forOrder($order, $order->status->value, $final->value);
        }

        $providerRef = $order->provider_user_ref ?? $order->provider_order_ref;

        if ($providerRef !== null) {
            $provider = $this->providers->for($order->provider_api);

            try {
                $provider->terminate($providerRef);
            } catch (ProxyProviderException $e) {
                if ($e->retryable) {
                    throw $e; // the job retries with backoff
                }

                return $this->transitions->transition($order, ProxyOrderStatus::NeedsReview, [
                    'source' => ProxyEventSource::System,
                    'reason_code' => 'provider_terminate_failed',
                    'attributes' => ['failure_code' => $e->safeCode],
                ]);
            }
        }

        return DB::transaction(function () use ($order, $final, $context): ProxyOrder {
            ProxyCredential::query()
                ->where('proxy_order_id', $order->getKey())
                ->where('status', ProxyCredentialStatus::Active->value)
                ->update([
                    'status' => ($final === ProxyOrderStatus::Expired ? ProxyCredentialStatus::Expired : ProxyCredentialStatus::Revoked)->value,
                    'updated_at' => now(),
                ]);

            return $this->transitions->transition($order, $final, [
                ...$context,
                'source' => $context['source'] ?? ProxyEventSource::System,
                'attributes' => ['delivery_state' => ProxyDeliveryState::Revoked],
            ]);
        });
    }
}