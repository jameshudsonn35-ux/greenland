<?php

namespace App\Services\Boost\Data;

final readonly class PlaceOrderRequest
{
    public function __construct(
        public string $serviceId,
        public string $link,
        public int $quantity,
        public ?string $comments = null,
    ) {}
}