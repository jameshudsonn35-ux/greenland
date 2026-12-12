<?php

namespace App\Enums;

enum GiftCardOrderStatus: string
{
    case AwaitingFunding = 'awaiting_funding';
    case Funded = 'funded';
    case Delivered = 'delivered';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Disputed = 'disputed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingFunding => __('Awaiting payment'),
            self::Funded => __('Payment confirmed'),
            self::Delivered => __('Card delivered'),
            self::Confirmed => __('Buyer confirmed'),
            self::Completed => __('Completed'),
            self::Cancelled => __('Cancelled'),
            self::Expired => __('Expired'),
            self::Disputed => __('In dispute'),
            self::Refunded => __('Refunded'),
        };
    }

    /** One of: success, info, warning, danger, muted. */
    public function tone(): string
    {
        return match ($this) {
            self::AwaitingFunding => 'warning',
            self::Funded, self::Delivered, self::Refunded => 'info',
            self::Confirmed, self::Completed => 'success',
            self::Expired, self::Disputed => 'danger',
            self::Cancelled => 'muted',
        };
    }
}
