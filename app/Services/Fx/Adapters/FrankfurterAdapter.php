<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;
use Carbon\CarbonImmutable;

/** Free, no key. ECB-based reference rates, published once per working day. */
class FrankfurterAdapter extends AbstractFxAdapter
{
    public function slug(): string
    {
        return 'frankfurter';
    }

    public function fetch(string $base): FxRateResult
    {
        // We do not pass "symbols": an unsupported code could make the whole call fail. We filter afterwards.
        $json = $this->getJson($this->baseUrl() . '/latest', ['base' => $base]);

        $rates = $this->cleanRates($json['rates'] ?? []);
        $respBase = strtoupper((string) ($json['base'] ?? $base));
        if (! $rates || empty($json['date'])) {
            throw new FxProviderException('invalid_response');
        }

        // The API gives only a date. Treat it as 00:00 UTC of that day.
        $observed = CarbonImmutable::parse($json['date'] . ' 00:00:00', 'UTC');

        return new FxRateResult($respBase, $rates, $observed, $this->hash($rates));
    }
}