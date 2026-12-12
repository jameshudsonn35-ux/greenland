<?php

namespace App\Services\Providers\Proxies\Data;

final readonly class ProxyUsageResult
{
    /** Amounts are decimal strings in the provider's GB, converted to bytes by the caller. */
    public function __construct(
        public string $usedGb,
        public ?string $remainingGb = null,
        public ?int $requestsTotal = null,
        public ?string $rawStatus = null,
    ) {}
}