<?php

namespace App\Services\Wallet;

use App\Enums\WalletAccountType;
use RuntimeException;

final class InsufficientWalletBalanceException extends RuntimeException
{
    public function __construct(public readonly WalletAccountType $accountType)
    {
        parent::__construct('The wallet account does not have enough available funds.');
    }
}
