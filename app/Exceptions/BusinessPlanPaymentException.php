<?php

namespace App\Exceptions;

use RuntimeException;

class BusinessPlanPaymentException extends RuntimeException
{
    public static function insufficientBalance(): self
    {
        return new self(__('Your available wallet balance is not enough to pay for this plan.'));
    }

    public static function priceUnavailable(): self
    {
        return new self(__('This seller plan price is no longer available. Please choose another option.'));
    }

    public static function activeSubscriptionExists(): self
    {
        return new self(__('You already have an active business plan.'));
    }

    public static function walletUnavailable(): self
    {
        return new self(__('Your wallet is not available for this payment. Please contact support.'));
    }
}
