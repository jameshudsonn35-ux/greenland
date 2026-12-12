<?php

namespace App\Services\Boost\Contracts;

use App\Models\Order;
use App\Models\User;
use App\Services\Boost\BoostFundsException;

/**
 * The only door to the wallet. The real implementation sits on your wallet and ledger services.
 * hold() must be atomic: either the full order total is held AND the order is marked paid
 * (payment_state = OrderStateMap::PAYMENT_PAID), or nothing changes.
 * settle() must be idempotent per order: keep $charge, return $refund to the buyer.
 */
interface BoostFunds
{
    public function isAvailable(): bool;

    /** Spendable balance as a decimal string, or null when unknown (the page then hides it). */
    public function available(User $user, string $currency): ?string;

    /** @throws BoostFundsException */
    public function hold(Order $order, User $buyer): void;

    /** @throws BoostFundsException */
    public function settle(Order $order, string $charge, string $refund, string $reason): void;
}