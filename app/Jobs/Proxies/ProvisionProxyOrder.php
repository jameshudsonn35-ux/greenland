<?php

namespace App\Jobs\Proxies;

use App\Models\ProxyOrder;
use App\Services\Proxies\ProxyProvisioningService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Dispatch this after payment is confirmed and the proxy_orders row exists. Retries only until the order is claimed. */
class ProvisionProxyOrder implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $uniqueFor = 600;

    public function __construct(public readonly int $proxyOrderId)
    {
        $this->onQueue((string) config('proxies.queue', 'default'));
    }

    public function uniqueId(): string
    {
        return 'proxy-provision-'.$this->proxyOrderId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(ProxyProvisioningService $service): void
    {
        $order = ProxyOrder::query()->find($this->proxyOrderId);

        if ($order !== null) {
            $service->provision($order);
        }
    }
}