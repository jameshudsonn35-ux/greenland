<?php

namespace App\Console\Commands;

use App\Services\GiftCards\GiftCardOrderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('giftcards:release-delivered-orders')]
#[Description('Release paid gift-card orders after the buyer confirmation window.')]
class ReleaseGiftCardOrders extends Command
{
    public function handle(GiftCardOrderService $orders): int
    {
        $released = $orders->releaseDueOrders();
        $this->info("Released {$released} gift-card order(s).");

        return self::SUCCESS;
    }
}
