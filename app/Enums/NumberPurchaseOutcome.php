<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum NumberPurchaseOutcome: string
{
    use EnumHelpers;

    case Allocated = 'allocated';
    case NoStock = 'no_stock';
    case InsufficientProviderBalance = 'insufficient_provider_balance';
    case Rejected = 'rejected';
    case Ambiguous = 'ambiguous';

    /** Ambiguous means "we do not know if the provider accepted it": never retry or fail over blindly. */
    public function isDefinitive(): bool
    {
        return $this !== self::Ambiguous;
    }

    public function isSuccess(): bool
    {
        return $this === self::Allocated;
    }
}