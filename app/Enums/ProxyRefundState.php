<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyRefundState: string
{
    use EnumHelpers;

    case NotApplicable = 'not_applicable';
    case Pending = 'pending';
    case Initiated = 'initiated';
    case Completed = 'completed';
    case Failed = 'failed';
    case Denied = 'denied';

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
}