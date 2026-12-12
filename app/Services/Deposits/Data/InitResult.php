<?php

namespace App\Services\Deposits\Data;

final readonly class InitResult
{
    public function __construct(
        public string $checkoutUrl,
        public ?string $providerTxId = null,
    ) {}
}