<?php

namespace App\Services\Providers\Proxies;

use RuntimeException;

/** Normalised provider failure. The message is safe to log; never put keys, credentials or raw bodies in it. */
final class ProxyProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $safeCode,
        public readonly bool $retryable = false,
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : $safeCode);
    }

    public static function unsupported(string $operation): self
    {
        return new self('unsupported_operation', false, "Provider does not support: {$operation}");
    }

    public static function transport(string $safeCode = 'transport_error'): self
    {
        return new self($safeCode, true);
    }
}