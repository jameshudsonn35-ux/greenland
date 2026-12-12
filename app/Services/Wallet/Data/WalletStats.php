<?php

namespace App\Services\Wallet\Data;

use App\Support\Money\Money;

final readonly class WalletStats
{
    public function __construct(
        public Money $deposited,
        public Money $withdrawn,
        public Money $spent,
        public Money $earned,
    ) {}
}