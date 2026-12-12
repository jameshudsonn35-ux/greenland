<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyOfferReviewStatus: string
{
    use EnumHelpers;

    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingReview],
            self::PendingReview => [self::Approved, self::Rejected, self::Draft],
            self::Approved => [self::Suspended],
            self::Suspended => [self::Approved, self::Rejected],
            self::Rejected => [self::Draft],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isSellable(): bool
    {
        return $this === self::Approved;
    }
}