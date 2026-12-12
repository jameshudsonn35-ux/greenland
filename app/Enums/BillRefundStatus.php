<?php

namespace App\Enums;

enum BillRefundStatus: string
{
    case NotApplicable = 'not_applicable';
    case Pending = 'pending';
    case Initiated = 'initiated';
    case Completed = 'completed';
    case Failed = 'failed';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NotApplicable => [self::Pending],
            self::Pending, self::Failed => [self::Initiated],
            self::Initiated => [self::Completed, self::Failed],
            self::Completed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
