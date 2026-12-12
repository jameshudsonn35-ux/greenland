<?php

namespace App\Services\Boost;

use RuntimeException;

final class BoostFundsException extends RuntimeException
{
    public static function insufficient(): self
    {
        return new self(__('Insufficient wallet balance. Please add funds and try again.'));
    }

    public static function failed(): self
    {
        return new self(__('The payment could not be completed. You have not been charged.'));
    }
}