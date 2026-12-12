<?php

namespace App\Services\Boost;

use RuntimeException;

/**
 * kind tells the caller what is safe to assume:
 *  rejected       - the provider answered with an error: the order does NOT exist.
 *  not_configured - nothing was sent: the order does NOT exist.
 *  transport / malformed - the outcome is UNKNOWN: never retry, never refund automatically.
 */
final class BoostProviderException extends RuntimeException
{
    public const REJECTED = 'rejected';

    public const TRANSPORT = 'transport';

    public const MALFORMED = 'malformed';

    public const NOT_CONFIGURED = 'not_configured';

    private function __construct(public readonly string $kind, string $message)
    {
        parent::__construct($message);
    }

    public static function rejected(string $providerMessage): self
    {
        return new self(self::REJECTED, self::clean($providerMessage));
    }

    public static function transport(string $message): self
    {
        return new self(self::TRANSPORT, $message);
    }

    public static function malformed(string $message): self
    {
        return new self(self::MALFORMED, $message);
    }

    public static function notConfigured(string $slug): self
    {
        return new self(self::NOT_CONFIGURED, "Provider '{$slug}' is not configured.");
    }

    /** True when nothing was placed at the provider. */
    public function orderDoesNotExist(): bool
    {
        return in_array($this->kind, [self::REJECTED, self::NOT_CONFIGURED], true);
    }

    /** Provider text is untrusted: strip markup and control characters and cap the length. Staff-only, never for customers. */
    private static function clean(string $message): string
    {
        $message = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags($message)));

        return $message === '' ? 'The provider returned an error.' : mb_substr($message, 0, 200);
    }
}