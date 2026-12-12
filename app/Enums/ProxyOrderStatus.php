<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum ProxyOrderStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Suspended = 'suspended';
    case QuotaExhausted = 'quota_exhausted';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case NeedsReview = 'needs_review';

    public function label(): string
    {
        return match ($this) {
            self::QuotaExhausted => 'Traffic used up',
            self::NeedsReview => 'Needs review',
            default => Str::headline($this->name),
        };
    }

    /**
     * Server-side state machine. Every status change must pass canTransitionTo().
     * Provisioning -> NeedsReview covers an ambiguous provider reply: never retry or fail over blindly.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Provisioning, self::Cancelled, self::Failed],
            self::Provisioning => [self::Active, self::Failed, self::NeedsReview],
            self::Active => [self::Suspended, self::QuotaExhausted, self::Expired, self::Cancelled, self::NeedsReview],
            self::Suspended => [self::Active, self::Expired, self::Cancelled, self::NeedsReview],
            self::QuotaExhausted => [self::Active, self::Expired, self::Cancelled, self::NeedsReview],
            self::NeedsReview => [self::Active, self::Suspended, self::Expired, self::Cancelled, self::Failed],
            self::Expired, self::Cancelled, self::Failed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** Only active orders may reveal or use credentials. */
    public function isUsable(): bool
    {
        return $this === self::Active;
    }

    /** Statuses where usage should still be synced from the provider. */
    public function shouldSyncUsage(): bool
    {
        return in_array($this, [self::Active, self::QuotaExhausted], true);
    }
}