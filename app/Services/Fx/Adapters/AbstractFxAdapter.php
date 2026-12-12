<?php

namespace App\Services\Fx\Adapters;

use App\Services\Fx\Contracts\FxRateProvider;
use App\Services\Fx\FxProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

abstract class AbstractFxAdapter implements FxRateProvider
{
    public function __construct(protected array $config = [])
    {
    }

    abstract public function slug(): string;

    protected function requiresKey(): bool
    {
        return false;
    }

    public function label(): string
    {
        return $this->config['label'] ?? $this->slug();
    }

    public function isConfigured(): bool
    {
        return ! $this->requiresKey() || filled($this->config['key'] ?? null);
    }

    public function minIntervalMinutes(): int
    {
        return (int) ($this->config['min_interval_minutes'] ?? 60);
    }

    /** null = any base */
    protected function bases(): ?array
    {
        return $this->config['bases'] ?? null;
    }

    public function supportsBase(string $base): bool
    {
        return $this->bases() === null || in_array($base, $this->bases(), true);
    }

    public function fallbackBase(): string
    {
        return $this->bases()[0] ?? 'USD';
    }

    protected function baseUrl(): string
    {
        return rtrim((string) ($this->config['base_url'] ?? ''), '/');
    }

    protected function key(): string
    {
        return (string) ($this->config['key'] ?? '');
    }

    /** Never lets a URL, key or response body escape: errors become safe codes. */
    protected function getJson(string $url, array $query = [], array $headers = []): array
    {
        try {
            $response = Http::acceptJson()->withHeaders($headers)
                ->connectTimeout(10)->timeout(25)->get($url, $query);
        } catch (ConnectionException) {
            throw new FxProviderException('connection_failed');
        } catch (\Throwable) {
            throw new FxProviderException('unexpected_error');
        }

        if ($response->failed()) {
            throw new FxProviderException('http_' . $response->status());
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new FxProviderException('invalid_response');
        }

        return $json;
    }

    /** Positive finite number -> decimal string with 12 decimals, else null. */
    protected function dec(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }
        $f = (float) $value;

        return (is_finite($f) && $f > 0) ? number_format($f, 12, '.', '') : null;
    }

    /** @return array<string,string> only valid 3-letter codes with valid positive rates */
    protected function cleanRates(array $raw): array
    {
        $out = [];
        foreach ($raw as $code => $value) {
            $code = strtoupper((string) $code);
            $rate = $this->dec($value);
            if ($rate !== null && preg_match('/^[A-Z]{3}$/', $code)) {
                $out[$code] = $rate;
            }
        }

        return $out;
    }

    protected function hash(array $rates): string
    {
        ksort($rates);

        return hash('sha256', json_encode($rates));
    }
}