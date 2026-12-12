<?php

namespace App\Enums;

enum WalletEntryKind: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Refund = 'refund';
    case Fee = 'fee';
    case Adjustment = 'adjustment';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => __('Deposit'),
            self::Withdrawal => __('Withdrawal'),
            self::Purchase => __('Purchase'),
            self::Sale => __('Sale'),
            self::Refund => __('Refund'),
            self::Fee => __('Fee'),
            self::Adjustment => __('Adjustment'),
            self::Other => __('Other'),
        };
    }

    /** Heroicons name, rendered with <flux:icon>. */
    public function icon(): string
    {
        return match ($this) {
            self::Deposit => 'arrow-down-left',
            self::Withdrawal => 'arrow-up-right',
            self::Purchase => 'shopping-bag',
            self::Sale => 'banknotes',
            self::Refund => 'arrow-uturn-left',
            self::Fee => 'receipt-percent',
            self::Adjustment => 'adjustments-horizontal',
            self::Other => 'arrows-right-left',
        };
    }

    /** One of: success, info, warning, violet, muted. */
    public function tone(): string
    {
        return match ($this) {
            self::Deposit, self::Sale => 'success',
            self::Withdrawal => 'info',
            self::Purchase => 'violet',
            self::Refund => 'warning',
            self::Fee, self::Adjustment, self::Other => 'muted',
        };
    }
}