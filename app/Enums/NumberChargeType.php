<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberChargeType: string
{
    use EnumHelpers;

    case AdditionalSms = 'additional_sms';
    case RentalExtension = 'rental_extension';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return Str::headline($this->name);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
