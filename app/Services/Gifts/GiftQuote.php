<?php

declare(strict_types=1);

namespace App\Services\Gifts;

final readonly class GiftQuote
{
    /**
     * @param  list<array{group: string, value: string, price_delta_minor: int}>  $options
     */
    public function __construct(
        public int $giftId,
        public int $quantity,
        public string $currency,
        public string $unitPrice,
        public string $subtotal,
        public string $deliveryFee,
        public string $total,
        public array $options,
    ) {}
}
