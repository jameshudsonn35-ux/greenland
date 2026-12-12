<?php

namespace App\Enums;

enum ReferralAttributionStatus: string
{
    case Attributed = 'attributed';
    case Qualified = 'qualified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Attributed => __('Signed up'),
            self::Qualified => __('Qualified'),
            self::Rejected => __('Not eligible'),
        };
    }

    /** One of: success, info, muted. */
    public function tone(): string
    {
        return match ($this) {
            self::Attributed => 'info',
            self::Qualified => 'success',
            self::Rejected => 'muted',
        };
    }
}