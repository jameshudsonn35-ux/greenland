<?php

namespace App\Enums;

enum GiftDeliveryStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DeliveryFailed = 'delivery_failed';
    case Returned = 'returned';
    case Canceled = 'canceled';

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::Pending->value,
            self::Processing->value,
            self::Shipped->value,
            self::OutForDelivery->value,
        ];
    }

    /**
     * @return list<string>
     */
    public static function closedValues(): array
    {
        return [
            self::DeliveryFailed->value,
            self::Returned->value,
            self::Canceled->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Order received'),
            self::Processing => __('Preparing your gift'),
            self::Shipped => __('Shipped'),
            self::OutForDelivery => __('Out for delivery'),
            self::Delivered => __('Delivered'),
            self::DeliveryFailed => __('Delivery issue'),
            self::Returned => __('Returned'),
            self::Canceled => __('Cancelled'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Delivered => 'success',
            self::DeliveryFailed, self::Returned, self::Canceled => 'danger',
            self::Pending, self::Processing => 'warning',
            self::Shipped, self::OutForDelivery => 'info',
        };
    }

    public function customerCanCancel(): bool
    {
        return in_array($this, [self::Pending, self::Processing], true);
    }
}
