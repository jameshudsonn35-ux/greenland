<?php

namespace App\Services\Marketplace\Checkout\Contracts;

use App\Models\Order;
use App\Models\User;

/**
 * The seam between "an order exists" and "the order is paid".
 */
interface OrderPaymentHandler
{
    public function isAvailable(): bool;

    /** Take payment idempotently; the caller wraps this in the order-creation transaction. */
    public function collect(Order $order, User $buyer): void;
}
