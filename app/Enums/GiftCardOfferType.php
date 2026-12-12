<?php

namespace App\Enums;

enum GiftCardOfferType: string
{
    case Buy = 'buy';
    case Sell = 'sell';

    public function label(): string
    {
        return match ($this) {
            self::Buy => __('Buying'),
            self::Sell => __('Selling'),
        };
    }
    //
}
