<?php

namespace App\Enums;

enum P2pAssetType: string
{
    case Coin = 'coin';
    case Stablecoin = 'stablecoin';

    public function label(): string
    {
        return match ($this) {
            self::Coin => __('Coin'),
            self::Stablecoin => __('Stablecoin'),
        };
    }
    //
}
