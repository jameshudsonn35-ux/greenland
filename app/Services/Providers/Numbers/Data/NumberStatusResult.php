<?php

namespace App\Services\Providers\Numbers\Data;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberRentalStatus;
use DateTimeImmutable;

final readonly class NumberStatusResult
{
    /**
     * @param  list<NumberProviderMessage>  $messages
     */
    public function __construct(
        public ?NumberActivationStatus $activationStatus = null,
        public ?NumberRentalStatus $rentalStatus = null,
        public ?string $providerRawStatus = null,
        public ?string $phoneNumber = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?DateTimeImmutable $cancelAllowedAt = null,
        public bool $canGetAnotherSms = false,
        public array $messages = [],
        public ?string $safeErrorCode = null,
    ) {}
}
