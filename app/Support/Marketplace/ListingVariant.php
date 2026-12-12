<?php

namespace App\Support\Marketplace;

final readonly class ListingVariant
{
    public function __construct(
        public int $id,
        public string $name,
        public string $price,
        public string $priceLabel,
        public ?int $stock,
    ) {}
}