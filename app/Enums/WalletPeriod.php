<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum WalletPeriod: string
{
    case All = 'all';
    case Days7 = '7d';
    case Days30 = '30d';
    case Days90 = '90d';
    case Year = 'year';

    public function label(): string
    {
        return match ($this) {
            self::All => __('All time'),
            self::Days7 => __('Last 7 days'),
            self::Days30 => __('Last 30 days'),
            self::Days90 => __('Last 90 days'),
            self::Year => __('This year'),
        };
    }

    /** Earliest moment included, or null for no lower bound. */
    public function since(): ?CarbonImmutable
    {
        $now = CarbonImmutable::now();

        return match ($this) {
            self::All => null,
            self::Days7 => $now->subDays(7),
            self::Days30 => $now->subDays(30),
            self::Days90 => $now->subDays(90),
            self::Year => $now->startOfYear(),
        };
    }
}