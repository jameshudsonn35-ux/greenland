<?php

namespace App\Services\Deposits\Data;

final readonly class InitRequest
{
    public function __construct(
        public string $reference,
        public string $amount,       // major units, e.g. "5000.00"
        public string $minor,        // integer string in minor units, e.g. "500000"
        public int $decimals,
        public string $currency,
        public string $email,
        public string $name,
        public string $callbackUrl,
        public string $description,
        public string $depositUuid,
        public ?int $userId = null,
        public ?string $countryCode = null,
    ) {}
}