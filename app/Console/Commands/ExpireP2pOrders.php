<?php

namespace App\Console\Commands;

use App\Enums\P2pOrderStatus;
use App\Models\P2pOrder;
use App\Services\P2p\P2pOrderService;
use Illuminate\Console\Command;

class ExpireP2pOrders extends Command
{
    protected $signature = 'p2p:expire-orders';

    protected $description = 'Refund P2P orders whose sellers did not mark crypto as sent before the deadline';

    public function handle(P2pOrderService $orders): int
    {
        $expiredCount = 0;

        P2pOrder::query()
            ->where('status', P2pOrderStatus::AwaitingCrypto)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($expiredOrders) use ($orders, &$expiredCount): void {
                foreach ($expiredOrders as $expiredOrder) {
                    if ($orders->expire($expiredOrder)) {
                        $expiredCount++;
                    }
                }
            });

        $this->info("Expired {$expiredCount} P2P order(s).");

        return self::SUCCESS;
    }
}
