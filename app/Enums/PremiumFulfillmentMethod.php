<?php

declare(strict_types=1);

namespace App\Enums;

enum PremiumFulfillmentMethod: string
{
    case OfficialGift = 'official_gift';
    case AuthorizedApi = 'authorized_api';
    case RedeemableCode = 'redeemable_code';
    case ManualFulfillment = 'manual_fulfillment';
    case CustomerAssisted = 'customer_assisted';

    public function label(): string
    {
        return match ($this) {
            self::OfficialGift => __('Official gift'),
            self::AuthorizedApi => __('Authorized provider'),
            self::RedeemableCode => __('Redeemable code'),
            self::ManualFulfillment => __('Handled by our team'),
            self::CustomerAssisted => __('Guided activation'),
        };
    }

    public function isManual(): bool
    {
        return in_array($this, [self::ManualFulfillment, self::CustomerAssisted], true);
    }
}
