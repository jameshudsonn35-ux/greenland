<?php

namespace App\Services\Providers\Bills;

use RuntimeException;

final class BillPaymentUnavailableException extends RuntimeException
{
    public static function closed(): self
    {
        return new self('Bill payment is currently unavailable.');
    }

    public static function providerNotReady(): self
    {
        return new self('No verified bill-payment provider is available for this service and country.');
    }
}
