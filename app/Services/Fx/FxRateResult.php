<?php

namespace App\Services\Fx;

use Carbon\CarbonImmutable;

final class FxRateResult
{
    /** @param array<string,string> $rates quote units per 1 unit of $base, as decimal strings */
    public function __construct(
        public readonly string $base,
        public readonly array $rates,
        public readonly CarbonImmutable $observedAt,
        public readonly string $hash,
    ) {
    }
}