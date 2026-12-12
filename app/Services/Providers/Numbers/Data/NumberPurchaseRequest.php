<?php

namespace App\Services\Providers\Numbers\Data;

use InvalidArgumentException;

final readonly class NumberPurchaseRequest
{
    public function __construct(
        public string $idempotencyKey,
        public string $serviceCode,
        public string $countryCode,
        public ?string $operator = null,
        public ?string $providerServiceCode = null,
        public ?string $providerCountryCode = null,
        public ?string $providerOperatorCode = null,
        public ?int $rentalHours = null,
        public ?string $maximumProviderCost = null,
        public ?string $providerCurrency = null,
    ) {
        if (trim($idempotencyKey) === '' || trim($serviceCode) === '' || trim($countryCode) === '') {
            throw new InvalidArgumentException('An idempotency key, service code, and country code are required.');
        }

        if ($rentalHours !== null && $rentalHours < 1) {
            throw new InvalidArgumentException('Rental hours must be a positive integer.');
        }
    }
}
