<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;
use Illuminate\Support\Str;

enum NumberRefundState: string
{
    use EnumHelpers;

    case NotApplicable = 'not_applicable';
    case Pending = 'pending';
    case Initiated = 'initiated';
    case Completed = 'completed';
    case Failed = 'failed';
    case Denied = 'denied';

    public function label(): string
    {
        return Str::headline($this->name);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NotApplicable => [self::Pending],
            self::Pending => [self::Initiated, self::Denied, self::NotApplicable],
            self::Initiated => [self::Completed, self::Failed],
            self::Failed => [self::Initiated, self::Denied],
            self::Completed, self::Denied => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
