<?php

namespace App\Enums;

enum WalletRowState: string
{
    case Completed = 'completed';
    case Pending = 'pending';
    case Reversed = 'reversed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Completed => __('Completed'),
            self::Pending => __('Pending'),
            self::Reversed => __('Reversed'),
            self::Failed => __('Failed'),
        };
    }
}