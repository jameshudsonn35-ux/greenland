<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyChargeType: string
{
    use EnumHelpers;

    case TopUp = 'top_up';
    case Renewal = 'renewal';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::TopUp => 'Top-up',
            default => ucfirst($this->value),
        };
    }
}