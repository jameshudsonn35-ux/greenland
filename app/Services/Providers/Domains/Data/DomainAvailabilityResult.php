<?php

namespace App\Services\Providers\Domains\Data;

final readonly class DomainAvailabilityResult
{
    public function __construct(
        public string $status,
        public ?string $price = null,
        public ?string $currency = null,
    ) {}

    public static function available(?string $price = null, ?string $currency = null): self
    {
        return new self('available', $price, $currency);
    }

    public static function taken(): self
    {
        return new self('taken');
    }

    public static function unsupported(): self
    {
        return new self('unsupported');
    }

    public static function restricted(): self
    {
        return new self('restricted');
    }

    public static function unknown(): self
    {
        return new self('unknown');
    }
}
