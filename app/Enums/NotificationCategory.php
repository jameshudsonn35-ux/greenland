<?php

namespace App\Enums;

/** Values match the notifications.categories admin setting. */
enum NotificationCategory: string
{
    case Orders = 'orders';
    case Wallet = 'wallet';
    case Messages = 'messages';
    case Merchant = 'merchant';
    case Security = 'security';
    case Promotions = 'promo';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Orders => __('Orders'),
            self::Wallet => __('Wallet'),
            self::Messages => __('Messages'),
            self::Merchant => __('Seller'),
            self::Security => __('Security'),
            self::Promotions => __('Promotions'),
            self::General => __('General'),
        };
    }

    /** Heroicons name, rendered with <flux:icon>. */
    public function icon(): string
    {
        return match ($this) {
            self::Orders => 'shopping-bag',
            self::Wallet => 'wallet',
            self::Messages => 'chat-bubble-left-right',
            self::Merchant => 'building-storefront',
            self::Security => 'shield-exclamation',
            self::Promotions => 'megaphone',
            self::General => 'bell',
        };
    }

    /** One of: success, info, warning, danger, primary, violet, muted. */
    public function tone(): string
    {
        return match ($this) {
            self::Orders => 'info',
            self::Wallet => 'success',
            self::Messages => 'primary',
            self::Merchant => 'violet',
            self::Security => 'danger',
            self::Promotions => 'warning',
            self::General => 'muted',
        };
    }

    /** General is the fallback bucket, not a filter. */
    public function isFilterable(): bool
    {
        return $this !== self::General;
    }

    /** @return list<self> */
    public static function filterable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $case) => $case->isFilterable()));
    }
}