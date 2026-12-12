<?php

declare(strict_types=1);

namespace App\Services\Premium;

final readonly class PremiumQuote
{
    public function __construct(
        public int $planId,
        public int $quantity,
        public string $currency,
        public string $unitPrice,
        public string $subtotal,
        public string $fee,
        public string $total,
    ) {}
}
