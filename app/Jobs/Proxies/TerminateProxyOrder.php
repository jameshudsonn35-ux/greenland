<?php

namespace App\Jobs\Proxies;

use App\Enums\ProxyOrderStatus;
use App\Models\ProxyOrder;
use App\Services\Proxies\ProxyTerminationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class TerminateProxyOrder implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $uniqueFor = 600;

    /** @param string $final value of ProxyOrderStatus::Expired or ProxyOrderStatus::Cancelled */
    public function __construct(
        public readonly int $proxyOrderId,
        public readonly string $final = 'expired',
        public readonly string $reason = 'term_ended',
    ) {
        $this->onQueue((string) config('proxies.queue', 'default'));
    }

    public function uniqueId(): string
    {
        return 'proxy-terminate-'.$this->proxyOrderId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900, 1800, 3600];
    }

    public function handle(ProxyTerminationService $service): void
    {
        $order = ProxyOrder::query()->find($this->proxyOrderId);

        if ($order !== null) {
            $service->terminate($order, ProxyOrderStatus::from($this->final), ['reason_code' => $this->reason]);
        }
    }
}