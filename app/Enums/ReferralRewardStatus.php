<?php

namespace App\Enums;

enum ReferralRewardStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Approved => __('Approved'),
            self::Paid => __('Paid'),
            self::Reversed => __('Reversed'),
        };
    }

    /** One of: success, info, warning, muted. */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'info',
            self::Paid => 'success',
            self::Reversed => 'muted',
        };
    }

    /** Earned but not yet paid out. */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::Approved;
    }
}