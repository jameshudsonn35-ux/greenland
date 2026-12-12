<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxRateResult;
use Carbon\CarbonImmutable;

/** Fixer. UNVERIFIED against a live key. Free plan: HTTP only, base EUR only (we cross-convert). */
class FixerAdapter extends AbstractFxAdapter
{
    public function slug(): string
    {
        return 'fixer';
    }

    protected function requiresKey(): bool
    {
        return true;
    }

    public function fetch(string $base): FxRateResult
    {
        $json = $this->getJson($this->baseUrl() . '/latest', ['access_key' => $this->key(), 'base' => $base]);

        if (empty($json['success'])) {
            throw new FxProviderException('api_' . preg_replace('/[^a-z0-9_-]/i', '', (string) ($json['error']['code'] ?? 'error')));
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