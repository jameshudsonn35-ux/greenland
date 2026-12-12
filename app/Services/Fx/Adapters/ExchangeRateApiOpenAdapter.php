<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;
use Carbon\CarbonImmutable;

/**
 * Free, no key, once a day, rate limited. ATTRIBUTION REQUIRED on pages that show these rates:
 * <a href="https://www.exchangerate-api.com">Rates By Exchange Rate API</a>. Do not redistribute the data.
 */
class ExchangeRateApiOpenAdapter extends AbstractFxAdapter
{
    public function slug(): string
    {
        return 'exchangerate_api_open';
    }

    public function fetch(string $base): FxRateResult
    {
        $json = $this->getJson($this->baseUrl() . '/latest/' . $base);

        if (($json['result'] ?? null) !== 'success') {
            throw new FxProviderException('api_' . preg_replace('/[^a-z0-9_-]/i', '', (string) ($json['error-type'] ?? 'error')));
        }

        $rates = $this->cleanRates($json['rates'] ?? []);
        if (! $rates) {
            throw new FxProviderException('invalid_response');
        }

        $observed = isset($json['time_last_update_unix'])
            ? CarbonImmutable::createFromTimestampUTC((int) $json['time_last_update_unix'])
            : CarbonImmutable::now('UTC');

        return new FxRateResult(strtoupper((string) ($json['base_code'] ?? $base)), $rates, $observed, $this->hash($rates));
    }
}