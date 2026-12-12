<?php

namespace App\Services\Proxies;

use App\Enums\ProxyEventSource;
use App\Enums\ProxyOrderStatus;
use App\Models\ProxyOrder;
use App\Models\ProxyUsageSnapshot;
use App\Services\Providers\Proxies\ProxyProviderException;
use App\Services\Providers\Proxies\ProxyProviderManager;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/** Pulls usage from the provider, stores history, and moves orders in or out of "traffic used up". */
final class ProxyUsageService
{
    public function __construct(
        private readonly ProxyProviderManager $providers,
        private readonly ProxyTransitionService $transitions,
    ) {}

    public function sync(ProxyOrder $order): ProxyOrder
    {
        $order = $order->fresh() ?? $order;

        if (! $order->status->shouldSyncUsage() || $order->provider_user_ref === null) {
            return $order;
        }

        $provider = $this->providers->for($order->provider_api);

        if (! $provider->capabilities()->supportsUsage) {
            return $order;
        }

        try {
            $usage = $provider->usage($order->provider_user_ref);
        } catch (ProxyProviderException $e) {
            return $this->recordFailure($order, $e);
        }

        $bytesPerGb = $this->bytesPerGb($order);
        $used = $this->toBytes($usage->usedGb, $bytesPerGb);
        $remaining = $usage->remainingGb !== null ? $this->toBytes($usage->remainingGb, $bytesPerGb) : null;
        $interval = max(1, (int) config('proxies.usage_sync_interval_minutes', 15));

        return DB::transaction(function () use ($order, $used, $remaining, $interval): ProxyOrder {
            $locked = ProxyOrder::query()->lockForUpdate()->findOrFail($order->getKey());

            if (! $locked->status->shouldSyncUsage()) {
                return $locked; // changed while we were calling the provider
            }

            $changed = $locked->traffic_used_bytes !== $used;

            $locked->forceFill([
                'traffic_used_bytes' => $used,
                'last_usage_sync_at' => now(),
                'next_usage_sync_at' => now()->addMinutes($interval),
                'usage_sync_attempts' => 0,
            ])->save();

            if ($changed) {
                ProxyUsageSnapshot::create([
                    'proxy_order_id' => $locked->getKey(),
                    'traffic_used_bytes' => $used,
                    'source' => ProxyEventSource::Poller,
                    'captured_at' => now(),
                ]);
            }

            // The provider's remaining figure wins when present (a top-up may not be reflected in our quota yet).
            $exhausted = $remaining !== null ? $remaining <= 0 : $locked->isQuotaExhausted();

            if ($exhausted && $locked->status === ProxyOrderStatus::Active) {
                $this->transitions->transition($locked, ProxyOrderStatus::QuotaExhausted, [
                    'source' => ProxyEventSource::Poller,
                    'reason_code' => 'quota_exhausted',
                    'only_from' => [ProxyOrderStatus::Active],
                ]);
            } elseif (! $exhausted && $locked->status === ProxyOrderStatus::QuotaExhausted) {
                $this->transitions->transition($locked, ProxyOrderStatus::Active, [
                    'source' => ProxyEventSource::Poller,
                    'reason_code' => 'quota_replenished',
                    'only_from' => [ProxyOrderStatus::QuotaExhausted],
                ]);
            }

            return $locked->fresh() ?? $locked;
        });
    }

    private function recordFailure(ProxyOrder $order, ProxyProviderException $e): ProxyOrder
    {
        $attempts = $order->usage_sync_attempts + 1;

        if ($e->safeCode === 'not_found' || $attempts >= 10) {
            $reason = $e->safeCode === 'not_found' ? 'provider_resource_missing' : 'usage_sync_failing';

            return $this->transitions->transition($order, ProxyOrderStatus::NeedsReview, [
                'source' => ProxyEventSource::Poller,
                'reason_code' => $reason,
                'only_from' => [ProxyOrderStatus::Active, ProxyOrderStatus::QuotaExhausted],
                'attributes' => ['failure_code' => $reason, 'usage_sync_attempts' => $attempts],
            ]);
        }

        $interval = max(1, (int) config('proxies.usage_sync_interval_minutes', 15));
        $backoff = min(120, $interval * (2 ** min($attempts, 4)));

        $order->forceFill([
            'usage_sync_attempts' => $attempts,
            'next_usage_sync_at' => now()->addMinutes($backoff),
        ])->save();

        return $order;
    }

    /** Bytes per GB this order was sold with (its quota divided by its quantity), falling back to the product's. */
    private function bytesPerGb(ProxyOrder $order): int
    {
        $milli = (int) str_replace('.', '', (string) $order->quantity); // quantity has 3 decimals

        if ($order->traffic_quota_bytes !== null && $milli > 0) {
            return intdiv($order->traffic_quota_bytes * 1000, $milli);
        }

        $order->loadMissing('product');

        return (int) ($order->product?->bytes_per_gb ?? 1_000_000_000);
    }

    private function toBytes(string $gb, int $bytesPerGb): int
    {
        return max(0, (int) BigDecimal::of($gb)->multipliedBy($bytesPerGb)->getIntegralPart());
    }
}