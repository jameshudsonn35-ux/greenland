<?php

namespace App\Enums;

enum GiftCardBrandCategory: string
{
    case Retail = 'retail';
    case Gaming = 'gaming';
    case Prepaid = 'prepaid';
    case Entertainment = 'entertainment';
    case Travel = 'travel';

    public function label(): string
    {
        return match ($this) {
            self::Retail => __('Retail'),
            self::Gaming => __('Gaming'),
            self::Prepaid => __('Prepaid'),
            self::Entertainment => __('Entertainment'),
            self::Travel => __('Travel'),
        };
    }
    //
}
