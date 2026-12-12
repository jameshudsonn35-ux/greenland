<?php

namespace App\Console\Commands;

use App\Jobs\Proxies\SyncProxyOrderUsage;
use App\Models\ProxyOrder;
use Illuminate\Console\Command;

class SyncProxyUsage extends Command
{
    protected $signature = 'proxies:sync-usage';

    protected $description = 'Queue a usage sync for every active proxy order that is due';

    public function handle(): int
    {
        $count = 0;

        ProxyOrder::query()
            ->dueForUsageSync()
            ->whereNotNull('provider_user_ref')
            ->chunkById(100, function ($orders) use (&$count): void {
                foreach ($orders as $order) {
                    SyncProxyOrderUsage::dispatch($order->getKey());
                    $count++;
                }
            });

        $this->info("Queued {$count} usage sync(s).");

        return self::SUCCESS;
    }
}