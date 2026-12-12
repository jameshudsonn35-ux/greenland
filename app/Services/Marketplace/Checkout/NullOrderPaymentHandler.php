<?php

namespace App\Services\Marketplace\Checkout;

use App\Models\Order;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;

final class NullOrderPaymentHandler implements OrderPaymentHandler
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function collect(Order $order, User $buyer): void
    {
        throw CheckoutException::closed();
    }
}