<?php

namespace App\Services\Withdrawals;

use RuntimeException;

/** Messages are safe to show to the user. */
final class WithdrawalException extends RuntimeException
{
    public static function message(string $message): self
    {
        return new self($message);
    }

    public static function unavailable(): self
    {
        return new self(__('Withdrawals are not available for this account right now.'));
    }
}