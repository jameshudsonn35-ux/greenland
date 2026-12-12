<?php

namespace App\Services\Deposits;

use RuntimeException;

final class DepositException extends RuntimeException
{
    public static function message(string $message): self
    {
        return new self($message);
    }

    public static function unavailable(): self
    {
        return new self(__('That payment method is not available right now.'));
    }
}