<?php

namespace App\Services\Boost;

final readonly class BoostQuote
{
    public function __construct(
        public int $serviceId,
        public string $title,
        public string $platformCode,
        public string $platformName,
        public string $serviceType,
        public string $currency,
        public string $unitPrice,
        public int $quantity,
        public string $total,
        public int $min,
        public int $max,
        public bool $refill,
        public bool $cancel,
        public ?int $guaranteeDays,
        public ?string $estimate,
        public ?string $imagePath,
    ) {}
}
