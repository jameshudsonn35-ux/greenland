<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberRestrictionType: string
{
    use EnumHelpers;

    case Blocked = 'blocked';
    case KycRequired = 'kyc_required';
    case ReviewRequired = 'review_required';

    public function label(): string
    {
        return match ($this) {
            self::KycRequired => 'KYC required',
            self::ReviewRequired => 'Review required',
            default => Str::headline($this->name),
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
