<?php

namespace App\Enums;

/** Values match referral_qualifications.qualification_type and the referrals.qualifying_events setting. */
enum ReferralQualificationType: string
{
    case FirstCompletedOrder = 'first_completed_order';
    case SellerVerified = 'seller_verified';

    public function title(): string
    {
        return match ($this) {
            self::FirstCompletedOrder => __('First completed order'),
            self::SellerVerified => __('Verified seller'),
        };
    }

    /** Past-tense line for the history list. */
    public function activityLabel(): string
    {
        return match ($this) {
            self::FirstCompletedOrder => __('Completed their first order'),
            self::SellerVerified => __('Became a verified seller'),
        };
    }

    /** Noun phrase used inside "how it works". */
    public function programLabel(): string
    {
        return match ($this) {
            self::FirstCompletedOrder => __('their first completed order'),
            self::SellerVerified => __('their verification as a seller'),
        };
    }

    /** Heroicons name for <flux:icon>. */
    public function icon(): string
    {
        return match ($this) {
            self::FirstCompletedOrder => 'shopping-bag',
            self::SellerVerified => 'check-badge',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}