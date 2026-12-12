<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredMarketplaceOrders extends Command
{
    protected $signature = 'marketplace:release-expired-orders';

    protected $description = 'Cancel unpaid marketplace orders past their payment window and give the reserved stock back';

    public function handle(): int
    {
        $minutes = max(5, (int) setting('payments.pending_expiry_minutes', 30));
        $released = 0;

        Order::query()
            ->where('status', OrderStateMap::PENDING_PAYMENT)
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->chunkById(100, function ($orders) use (&$released): void {
                foreach ($orders as $order) {
                    DB::transaction(function () use ($order, &$released): void {
                        $locked = Order::query()->lockForUpdate()->find($order->getKey());

                        // someone may have paid in the meantime: only cancel orders that are still unpaid
                        if ($locked === null || (string) ($locked->status instanceof \BackedEnum ? $locked->status->value : $locked->status) !== OrderStateMap::PENDING_PAYMENT) {
                            return;
                        }

                        $reserved = JsonColumn::decode($locked->metadata)['stock_reserved'] ?? null;

                        if (is_array($reserved) && in_array($reserved['table'] ?? null, ['products', 'product_variants'], true)) {
                            DB::table($reserved['table'])->where('id', (int) $reserved['id'])->increment('stock_quantity', (int) $reserved['quantity']);
                        }

                        $locked->forceFill([
                            'status' => OrderStateMap::CANCELED,
                            'canceled_at' => now(),
                            'cancel_reason' => 'payment_expired',
                        ])->save();

                        $released++;
                    });
                }
            });

        $this->info("Released {$released} expired order(s).");

        return self::SUCCESS;
    }
}