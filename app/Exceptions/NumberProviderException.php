<?php

namespace App\Exceptions;

use RuntimeException;

class NumberProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $safeErrorCode,
        public readonly bool $retryable,
    ) {
        parent::__construct("Temporary-number provider error [{$safeErrorCode}].");
    }
}
