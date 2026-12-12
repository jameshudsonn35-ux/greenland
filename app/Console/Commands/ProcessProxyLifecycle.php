<?php

namespace App\Console\Commands;

use App\Enums\ProxyOrderStatus;
use App\Jobs\Proxies\TerminateProxyOrder;
use App\Models\ProxyOrder;
use App\Services\Proxies\ProxyProvisioningService;
use App\Services\Proxies\ProxySettlementService;
use Illuminate\Console\Command;

class ProcessProxyLifecycle extends Command
{
    protected $signature = 'proxies:process-lifecycle';

    protected $description = 'Queue termination of expired proxy orders and flag orders stuck in provisioning';

    public function handle(ProxyProvisioningService $provisioning, ProxySettlementService $settlements): int
    {
        $expired = 0;

        ProxyOrder::query()->overdue()->chunkById(100, function ($orders) use (&$expired): void {
            foreach ($orders as $order) {
                TerminateProxyOrder::dispatch($order->getKey(), ProxyOrderStatus::Expired->value, 'term_ended');
                $expired++;
            }
        });

        $stuck = $provisioning->flagStuck();
        $settled = $settlements->retryDeliveredSettlements();
        $refunded = $settlements->retryFailedRefunds();

        $this->info("Queued {$expired} expiry termination(s); flagged {$stuck} stuck provisioning order(s); settled {$settled} delivered order(s); refunded {$refunded} failed order(s).");

        return self::SUCCESS;
    }
}
