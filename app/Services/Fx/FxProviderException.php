<?php

namespace App\Services\Fx;

use RuntimeException;

/** Carries ONLY a safe, non-secret code. Never put URLs, keys or raw bodies in here. */
class FxProviderException extends RuntimeException
{
    public function __construct(public readonly string $safeCode)
    {
        parent::__construct($safeCode);
    }

    public function isCredentialError(): bool
    {
        return in_array($this->safeCode, [
            'http_401', 'http_403', 'api_401', 'api_101', 'api_invalid-key', 'api_invalid_access_key', 'api_missing_access_key',
        ], true);
    }
}