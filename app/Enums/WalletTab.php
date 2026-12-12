<?php

namespace App\Enums;

enum WalletTab: string
{
    case All = 'all';
    case Deposits = 'deposits';
    case Withdrawals = 'withdrawals';
    case Purchases = 'purchases';
    case Sales = 'sales';
    case Refunds = 'refunds';

    public function label(): string
    {
        return match ($this) {
            self::All => __('All'),
            self::Deposits => __('Deposits'),
            self::Withdrawals => __('Withdrawals'),
            self::Purchases => __('Purchases'),
            self::Sales => __('Sales'),
            self::Refunds => __('Refunds'),
        };
    }

    /**
     * Entry kinds this tab shows. An empty list means "everything".
     *
     * @return list<WalletEntryKind>
     */
    public function kinds(): array
    {
        return match ($this) {
            self::All => [],
            self::Deposits => [WalletEntryKind::Deposit],
            self::Withdrawals => [WalletEntryKind::Withdrawal],
            self::Purchases => [WalletEntryKind::Purchase],
            self::Sales => [WalletEntryKind::Sale],
            self::Refunds => [WalletEntryKind::Refund],
        };
    }
}