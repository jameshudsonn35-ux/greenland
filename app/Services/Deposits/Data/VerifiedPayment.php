<?php

namespace App\Services\Deposits\Data;

final readonly class VerifiedPayment
{
    public function __construct(
        public PaymentOutcome $outcome,
        public string $reference,
        public ?string $amount,       // major units as reported by the gateway
        public ?string $currency,
        public ?string $providerTxId,
        public string $rawStatus,
    ) {}
}