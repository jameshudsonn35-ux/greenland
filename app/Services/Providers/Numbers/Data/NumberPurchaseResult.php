<?php

namespace App\Services\Providers\Numbers\Data;

use App\Enums\NumberPurchaseOutcome;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class NumberPurchaseResult
{
    public function __construct(
        public NumberPurchaseOutcome $outcome,
        public ?string $providerReference = null,
        public ?string $phoneNumber = null,
        public ?string $providerCost = null,
        public ?string $providerCostCurrency = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?DateTimeImmutable $cancelAllowedAt = null,
        public ?string $providerRawStatus = null,
        public ?string $safeErrorCode = null,
    ) {}

    public static function failed(NumberPurchaseOutcome $outcome, ?string $safeErrorCode = null): self
    {
        if ($outcome->isSuccess() || ! $outcome->isDefinitive()) {
            throw new InvalidArgumentException('A failed purchase result requires a definitive failure outcome.');
        }

        return new self($outcome, safeErrorCode: $safeErrorCode);
    }

    public static function ambiguous(?string $safeErrorCode = null): self
    {
        return new self(NumberPurchaseOutcome::Ambiguous, safeErrorCode: $safeErrorCode);
    }
}
