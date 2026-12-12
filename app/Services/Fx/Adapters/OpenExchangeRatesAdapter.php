<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;
use Carbon\CarbonImmutable;

/** Open Exchange Rates. The key is sent in a header, not in the URL. Free plan: USD base only. */
class OpenExchangeRatesAdapter extends AbstractFxAdapter
{
    public function slug(): string
    {
        return 'openexchangerates';
    }

    protected function requiresKey(): bool
    {
        return true;
    }

    public function fetch(string $base): FxRateResult
    {
        $json = $this->getJson(
            $this->baseUrl() . '/latest.json',
            ['base' => $base],
            ['Authorization' => 'Token ' . $this->key()]
        );

        if (! empty($json['error'])) {
            throw new FxProviderException('api_' . (int) ($json['status'] ?? 0));
        }

        $rates = $this->cleanRates($json['rates'] ?? []);
        if (! $rates || empty($json['timestamp'])) {
            throw new FxProviderException('invalid_response');
        }

        return new FxRateResult(
            strtoupper((string) ($json['base'] ?? $base)),
            $rates,
            CarbonImmutable::createFromTimestampUTC((int) $json['timestamp']),
            $this->hash($rates)
        );
    }
}