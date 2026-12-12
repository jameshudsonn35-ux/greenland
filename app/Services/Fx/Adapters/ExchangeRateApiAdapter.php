<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;
use Carbon\CarbonImmutable;

/** Keyed ExchangeRate-API v6. The key is part of the URL path, so URLs must never be logged. */
class ExchangeRateApiAdapter extends AbstractFxAdapter
{
    public function slug(): string
    {
        return 'exchangerate_api';
    }

    protected function requiresKey(): bool
    {
        return true;
    }

    public function fetch(string $base): FxRateResult
    {
        $json = $this->getJson($this->baseUrl() . '/' . rawurlencode($this->key()) . '/latest/' . $base);

        if (($json['result'] ?? null) !== 'success') {
            throw new FxProviderException('api_' . preg_replace('/[^a-z0-9_-]/i', '', (string) ($json['error-type'] ?? 'error')));
        }

        // Field name differs between documentation sources, so accept both.
        $rates = $this->cleanRates($json['conversion_rates'] ?? $json['rates'] ?? []);
        if (! $rates) {
            throw new FxProviderException('invalid_response');
        }

        $observed = isset($json['time_last_update_unix'])
            ? CarbonImmutable::createFromTimestampUTC((int) $json['time_last_update_unix'])
            : CarbonImmutable::now('UTC');

        return new FxRateResult(strtoupper((string) ($json['base_code'] ?? $base)), $rates, $observed, $this->hash($rates));
    }
}