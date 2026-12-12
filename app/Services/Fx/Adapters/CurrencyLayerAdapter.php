<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;
use Carbon\CarbonImmutable;

/** currencylayer. UNVERIFIED against a live key. Quotes look like {"USDEUR": 0.92}. */
class CurrencyLayerAdapter extends AbstractFxAdapter
{
    public function slug(): string
    {
        return 'currencylayer';
    }

    protected function requiresKey(): bool
    {
        return true;
    }

    public function fetch(string $base): FxRateResult
    {
        $json = $this->getJson($this->baseUrl() . '/live', ['access_key' => $this->key(), 'source' => $base]);

        if (empty($json['success'])) {
            throw new FxProviderException('api_' . preg_replace('/[^a-z0-9_-]/i', '', (string) ($json['error']['code'] ?? 'error')));
        }

        $source = strtoupper((string) ($json['source'] ?? $base));
        $raw = [];
        foreach (($json['quotes'] ?? []) as $pair => $value) {
            if (str_starts_with((string) $pair, $source) && strlen((string) $pair) === 6) {
                $raw[substr((string) $pair, 3)] = $value;      // "USDEUR" -> "EUR"
            }
        }

        $rates = $this->cleanRates($raw);
        if (! $rates || empty($json['timestamp'])) {
            throw new FxProviderException('invalid_response');
        }

        return new FxRateResult($source, $rates, CarbonImmutable::createFromTimestampUTC((int) $json['timestamp']), $this->hash($rates));
    }
}