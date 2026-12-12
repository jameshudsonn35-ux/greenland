<?php

namespace App\Exceptions;

use RuntimeException;

final class BillPaymentCheckoutException extends RuntimeException
{
    public static function closed(): self
    {
        return new self(__('Bill payment is temporarily unavailable.'));
    }

    public static function invalid(): self
    {
        return new self(__('The bill payment details are invalid.'));
    }

    public static function unavailable(): self
    {
        return new self(__('This bill product is no longer available.'));
    }

    public static function priceChanged(): self
    {
        return new self(__('The bill payment price changed. Review the current price and try again.'));
    }

    public static function verifyEmail(): self
    {
        return new self(__('Verify your email address before paying a bill.'));
    }

    public static function tooMany(int $seconds): self
    {
        return new self(__('Please wait :seconds seconds before trying another bill payment.', ['seconds' => $seconds]));
    }
}
