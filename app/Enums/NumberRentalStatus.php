<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberRentalStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case NeedsReview = 'needs_review';

    public function label(): string
    {
        return $this === self::NeedsReview ? 'Needs review' : Str::headline($this->name);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Active, self::Failed, self::Cancelled, self::NeedsReview],
            self::Active => [self::Expired, self::Cancelled, self::NeedsReview],
            self::NeedsReview => [self::Active, self::Expired, self::Cancelled, self::Failed],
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

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
