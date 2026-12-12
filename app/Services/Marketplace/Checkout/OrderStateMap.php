<?php

namespace App\Services\Marketplace\Checkout;

/**
 * Every order state value the marketplace writes, in ONE place.
 * tests/Unit/Marketplace/OrderStateMapTest.php checks these against your OrderStatus enum.
 * If your payment_state / fulfillment_state / item status vocabulary differs, change it here only.
 */
final class OrderStateMap
{
    public const PENDING_PAYMENT = 'pending_payment';

    public const CANCELED = 'canceled';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_PARTIALLY_REFUNDED = 'partially_refunded';

    public const PAYMENT_REFUNDED = 'refunded';

    public const FULFILLMENT_NOT_STARTED = 'not_started';

    public const FULFILLMENT_AWAITING_BUYER_CONFIRMATION = 'awaiting_buyer_confirmation';

    public const FULFILLMENT_COMPLETED = 'completed';

    public const FULFILLMENT_PARTIALLY_COMPLETED = 'partially_completed';

    public const FULFILLMENT_CANCELED = 'canceled';

    public const ITEM_PENDING = 'pending';

    public const ITEM_CANCELED = 'canceled';

    public const ITEM_DELIVERED = 'delivered';
}
