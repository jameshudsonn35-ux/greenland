<?php

namespace App\Support\P2p;

final readonly class P2pOffer
{
    public function __construct(
        public string $reference,
        public string $merchant,
        public ?string $avatarUrl,
        public ?int $completionRate,
        public ?int $positiveRate,
        public int $trades,
        public ?int $releaseMinutes,
        public string $asset,
        public string $network,
        public string $fiat,
        public string $priceLabel,
        public string $availableLabel,
        public string $minLabel,
        public string $maxLabel,
        public int $fulfilMinutes,
        public ?string $terms,
        public bool $verifiedBuyersOnly,
        public bool $isOwn,
    ) {}
}