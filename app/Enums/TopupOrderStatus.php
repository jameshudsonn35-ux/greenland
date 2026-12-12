<?php

namespace App\Enums;

enum TopupOrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Reconciling = 'reconciling';
    case Completed = 'completed';
    case Failed = 'failed';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Processing, self::Failed],
            self::Processing => [self::Completed, self::Failed, self::Reconciling, self::Pending],
            self::Reconciling => [self::Completed, self::Failed, self::Processing],
            self::Completed, self::Failed => [],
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
}
