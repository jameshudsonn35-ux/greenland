<?php

namespace App\Services\Boost\Data;

final readonly class ProviderService
{
    /** @param string $rate provider cost per 1,000 units, as an exact decimal string */
    public function __construct(
        public string $id,
        public string $name,
        public string $category,
        public string $type,
        public string $rate,
        public int $min,
        public int $max,
        public bool $refill,
        public bool $cancel,
        public bool $dripfeed,
    ) {}

    /** Changes when anything that matters for pricing or eligibility changes. */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode([$this->name, $this->category, $this->type, $this->rate, $this->min, $this->max, $this->refill, $this->cancel, $this->dripfeed], JSON_THROW_ON_ERROR));
    }

    /** Only plain "Default" services need nothing beyond a link and a quantity. */
    public function isPlain(): bool
    {
        return strcasecmp($this->type, 'Default') === 0;
    }
}