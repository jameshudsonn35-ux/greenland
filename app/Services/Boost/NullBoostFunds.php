<?php

namespace App\Services\Boost;

use App\Models\Order;
use App\Models\User;
use App\Services\Boost\Contracts\BoostFunds;

/** Default binding: ordering stays closed until a real funds implementation is bound. */
final class NullBoostFunds implements BoostFunds
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function available(User $user, string $currency): ?string
    {
        return null;
    }

    public function hold(Order $order, User $buyer): void
    {
        throw BoostFundsException::failed();
    }

    public function settle(Order $order, string $charge, string $refund, string $reason): void
    {
        throw BoostFundsException::failed();
    }
}