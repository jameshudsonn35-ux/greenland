<?php

namespace App\Jobs\Proxies;

use App\Models\ProxyOrder;
use App\Services\Proxies\ProxyUsageService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncProxyOrderUsage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 300;

    public function __construct(public readonly int $proxyOrderId)
    {
        $this->onQueue((string) config('proxies.queue', 'default'));
    }

    public function uniqueId(): string
    {
        return 'proxy-usage-'.$this->proxyOrderId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(ProxyUsageService $service): void
    {
        $order = ProxyOrder::query()->find($this->proxyOrderId);

        if ($order !== null) {
            $service->sync($order);
        }
    }
}