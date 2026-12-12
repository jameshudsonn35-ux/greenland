<?php

namespace App\Services\Providers\Bills;

use RuntimeException;
use Throwable;

final class BillPaymentProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $safeErrorCode,
        string $message,
        public readonly bool $outcomeUnknown = false,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
