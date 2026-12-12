<?php

namespace App\Services\Captcha;

final class CaptchaResult
{
    /** @param array<int,string> $errorCodes */
    private function __construct(
        public readonly bool $success,
        public readonly bool $unavailable,
        public readonly string $safeCode,
        public readonly array $errorCodes = [],
        public readonly ?string $hostname = null,
    ) {
    }

    public static function passed(?string $hostname = null): self
    {
        return new self(true, false, 'ok', [], $hostname);
    }

    /** The visitor failed the check (bad, missing or reused token). */
    public static function failed(string $safeCode, array $errorCodes = []): self
    {
        return new self(false, false, $safeCode, $errorCodes);
    }

    /** The provider could not be reached or answered nonsense. Not the visitor's fault. */
    public static function unavailable(string $safeCode): self
    {
        return new self(false, true, $safeCode);
    }
}