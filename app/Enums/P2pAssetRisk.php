<?php

namespace App\Enums;

enum P2pAssetRisk: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => __('Low risk'),
            self::Medium => __('Medium risk'),
            self::High => __('High risk'),
        };
    }
    //
}
