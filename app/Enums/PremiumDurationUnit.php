<?php

declare(strict_types=1);

namespace App\Enums;

enum PremiumDurationUnit: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function label(int $count): string
    {
        return match ($this) {
            self::Day => trans_choice(':n day|:n days', $count, ['n' => $count]),
            self::Week => trans_choice(':n week|:n weeks', $count, ['n' => $count]),
            self::Month => trans_choice(':n month|:n months', $count, ['n' => $count]),
            self::Year => trans_choice(':n year|:n years', $count, ['n' => $count]),
        };
    }
}
