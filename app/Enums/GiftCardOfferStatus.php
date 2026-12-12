<?php

namespace App\Enums;

enum GiftCardOfferStatus: string
{
    case PendingReview = 'pending_review';
    case Active = 'active';
    case Paused = 'paused';
    case Closed = 'closed';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => __('Pending review'),
            self::Active => __('Active'),
            self::Paused => __('Paused'),
            self::Closed => __('Closed'),
            self::Rejected => __('Rejected'),
            self::Expired => __('Expired'),
        };
    }
    //
}
