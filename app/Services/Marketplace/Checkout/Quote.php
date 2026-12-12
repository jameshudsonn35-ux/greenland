<?php

namespace App\Services\Marketplace\Checkout;

final readonly class Quote
{
    public function __construct(
        public int $productId,
        public ?int $variantId,
        public ?int $sellerId,
        public string $title,
        public ?string $variantName,
        public ?string $imagePath,
        public string $currency,
        public string $unitPrice,
        public int $quantity,
        public string $subtotal,
        public string $feePercent,
        public string $fee,
        public string $total,
        public string $sellerFee,
        public string $sellerNet,
        public string $fulfillmentMode,
        public ?int $stock,
        public int $minQuantity,
        public int $maxQuantity,
    ) {}
}