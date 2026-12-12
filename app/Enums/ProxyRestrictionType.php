<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum ProxyRestrictionType: string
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
}