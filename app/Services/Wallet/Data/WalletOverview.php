<?php

namespace App\Services\Wallet\Data;

use App\Support\Money\Money;

final readonly class WalletOverview
{
    /**
     * @param  list<string>  $currencies  Wallet currencies the user holds; never empty.
     * @param  list<WalletRow>  $inProgress  Items that have not settled yet.
     */
    public function __construct(
        public array $currencies,
        public string $activeCurrency,
        public Money $available,
        public Money $held,
        public Money $pending,
        public WalletStats $stats,
        public array $inProgress,
        public bool $hasTransactions,
        public int $settlementDays,
        public bool $showPending = false,
        public ?Money $estimate = null,
        public ?string $estimateNote = null,
        public bool $canDeposit = true,
        public bool $canWithdraw = true,
        public ?string $withdrawNote = null,
        public bool $isDemo = false,
    ) {}
}