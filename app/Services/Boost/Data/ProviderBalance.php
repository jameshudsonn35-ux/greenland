<?php

namespace App\Services\Boost\Data;

final readonly class ProviderBalance
{
    public function __construct(public string $amount, public string $currency) {}
}