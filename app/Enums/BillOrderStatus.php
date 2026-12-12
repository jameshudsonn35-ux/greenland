<?php

namespace App\Enums;

enum BillOrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Reconciling = 'reconciling';
    case Unknown = 'unknown';
    case Completed = 'completed';
    case Failed = 'failed';
    case Reversed = 'reversed';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Processing, self::Failed, self::Unknown],
            self::Processing => [self::Completed, self::Failed, self::Reconciling, self::Unknown],
            self::Reconciling => [self::Completed, self::Failed, self::Processing, self::Unknown],
            self::Unknown => [self::Reconciling, self::Completed, self::Failed],
            self::Completed => [self::Reversed],
            self::Failed, self::Reversed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Failed, self::Reversed], true);
    }
}
