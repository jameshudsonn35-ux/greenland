<?php

namespace App\Support\Boost;

/** Every state string the boosting module writes. Order values are checked against your OrderStatus and OrderStateMap in tests. */
final class BoostStates
{
    public const FULFILLMENT_MODE = 'provider_api';

    // provider_order_attempts.state
    public const A_QUEUED = 'queued';

    public const A_SUBMITTED = 'submitted';

    public const A_PENDING = 'pending';

    public const A_PROCESSING = 'processing';

    public const A_PARTIAL = 'partially_fulfilled';

    public const A_FULFILLED = 'fulfilled';

    public const A_FAILED = 'failed';

    public const A_CANCELED = 'canceled';

    public const A_UNKNOWN = 'unknown';

    public const A_REVIEW = 'needs_review';

    public const POLLED = [self::A_SUBMITTED, self::A_PENDING, self::A_PROCESSING];

    public const OPEN = [self::A_QUEUED, self::A_SUBMITTED, self::A_PENDING, self::A_PROCESSING];

    public const ATTENTION = [self::A_UNKNOWN, self::A_REVIEW];

    // orders.status
    public const ORDER_PENDING_PAYMENT = 'pending_payment';

    public const ORDER_PAID = 'paid';

    public const ORDER_IN_PROGRESS = 'in_progress';

    public const ORDER_COMPLETED = 'completed';

    public const ORDER_PARTIALLY_REFUNDED = 'partially_refunded';

    public const ORDER_REFUNDED = 'refunded';

    public const ORDER_CANCELED = 'canceled';

    public const ORDER_OPEN = [self::ORDER_PENDING_PAYMENT, self::ORDER_PAID, self::ORDER_IN_PROGRESS];

    public const ORDER_FINAL = [self::ORDER_COMPLETED, self::ORDER_PARTIALLY_REFUNDED, self::ORDER_REFUNDED, self::ORDER_CANCELED];

    // orders.payment_state, fulfillment_state and order_items.status
    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_PARTIALLY_REFUNDED = 'partially_refunded';

    public const PAYMENT_REFUNDED = 'refunded';

    public const FULFILLMENT_NOT_STARTED = 'not_started';

    public const FULFILLMENT_IN_PROGRESS = 'in_progress';

    public const FULFILLMENT_COMPLETED = 'completed';

    public const FULFILLMENT_PARTIAL = 'partially_completed';

    public const FULFILLMENT_CANCELED = 'canceled';

    public const ITEM_PENDING = 'pending';

    public const ITEM_DELIVERED = 'delivered';

    public const ITEM_PARTIAL = 'partial';

    public const ITEM_CANCELED = 'canceled';
}