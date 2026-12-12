<?php

namespace App\Enums;

enum ReferralFilter: string
{
    case All = 'all';
    case Waiting = 'waiting';
    case Qualified = 'qualified';

    public function label(): string
    {
        return match ($this) {
            self::All => __('All'),
            self::Waiting => __('Waiting'),
            self::Qualified => __('Qualified'),
        };
    }

    /**
     * Attribution statuses this tab shows. An empty list means "everything".
     *
     * @return list<string>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::All => [],
            self::Waiting => [ReferralAttributionStatus::Attributed->value],
            self::Qualified => [ReferralAttributionStatus::Qualified->value],
        };
    }
}