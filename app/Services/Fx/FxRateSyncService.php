<?php

namespace App\Services\Fx;

use App\Models\Currency;
use App\Models\FxRateSnapshot;
use App\Models\Provider;
use App\Models\ProviderHealthCheck;
use App\Models\Setting;
use App\Services\Fx\Contracts\FxRateProvider;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use RuntimeException;

class FxRateSyncService
{
    public function __construct(private FxProviderRegistry $registry)
    {
    }

    /**
     * @param array{provider?:?string, currencies?:array, no_fallback?:bool, force?:bool, dry_run?:bool} $opt
     * @return array{base:string, rows:array<int,array>, missing:array<int,string>, written:int}
     */
    public function sync(array $opt = []): array
    {
        $base = strtoupper((string) Setting::get('fx.base_currency', config('fx.base_currency')));
        $targets = ! empty($opt['currencies'])
            ? array_values(array_diff(array_map('strtoupper', $opt['currencies']), [$base]))
            : Currency::where('is_active', true)->where('code', '!=', $base)->pluck('code')->all();

        if (! $targets) {
            throw new RuntimeException('No target currencies. Run: php artisan db:seed --class=CurrencySeeder');
        }
        if (! Currency::where('code', $base)->exists()) {
            throw new RuntimeException("Base currency {$base} is not in the currencies table.");
        }

        $chain = $this->registry->chain($opt['provider'] ?? null);
        if (! empty($opt['no_fallback'])) {
            $chain = $chain->take(1);
        }
        if ($chain->isEmpty()) {
            throw new RuntimeException('No enabled, usable fx_rates provider found. Run: php artisan db:seed --class=FxProviderSeeder');
        }

        $staleMinutes = (int) Setting::get('fx.max_staleness_minutes', config('fx.max_staleness_minutes'));
        $jumpLimit = (float) Setting::get('fx.max_jump_percent', config('fx.max_jump_percent'));
        $remaining = array_flip($targets);
        $rows = [];
        $written = 0;

        foreach ($chain as $entry) {
            if (! $remaining) {
                break;
            }

            /** @var Provider $provider */
            $provider = $entry['provider'];
            /** @var FxRateProvider $adapter */
            $adapter = $entry['adapter'];
            $row = ['provider' => $provider->slug, 'status' => '', 'currencies' => 0, 'note' => ''];

            if (! $adapter->isConfigured()) {
                $row['status'] = 'skipped';
                $row['note'] = 'no API key in .env';
                $rows[] = $row;
                continue;
            }

            if (empty($opt['force'])) {
                $covered = FxRateSnapshot::where('fx_provider_id', $entry['fx_provider']->id)
                    ->where('base_currency', $base)
                    ->where('fetched_at', '>=', now()->subMinutes($adapter->minIntervalMinutes()))
                    ->pluck('quote_currency')->all();
                if ($covered) {
                    foreach ($covered as $c) {
                        unset($remaining[$c]);
                    }
                    $row['status'] = 'fresh';
                    $row['currencies'] = count($covered);
                    $row['note'] = "fetched within {$adapter->minIntervalMinutes()} min (use --force)";
                    $rows[] = $row;
                    continue;
                }
            }

            $started = hrtime(true);
            try {
                $result = $this->fetchNormalized($adapter, $base);
            } catch (FxProviderException $e) {
                $this->recordHealth($provider, $e->isCredentialError() ? 'credentials_invalid' : 'degraded', $started, $e->safeCode);
                $row['status'] = 'failed';
                $row['note'] = $e->safeCode;
                $rows[] = $row;
                continue;
            }

            $subset = array_intersect_key($result->rates, $remaining);
            $stale = $result->observedAt->lt(now()->subMinutes($staleMinutes));

            if (empty($opt['dry_run'])) {
                foreach ($subset as $code => $rate) {
                    $quality = $stale ? 'stale' : 'ok';
                    $previous = FxRateSnapshot::currentRate($base, $code);
                    if ($previous && (float) $previous->rate > 0) {
                        $jump = abs((float) $rate - (float) $previous->rate) / (float) $previous->rate * 100;
                        if ($jump > $jumpLimit) {
                            $quality = 'suspect';
                        }
                    }

                    FxRateSnapshot::updateOrCreate(
                        [
                            'fx_provider_id'       => $entry['fx_provider']->id,
                            'base_currency'        => $base,
                            'quote_currency'       => $code,
                            'provider_observed_at' => $result->observedAt,
                        ],
                        [
                            'rate'          => $rate,
                            'fetched_at'    => now(),
                            'source_label'  => $adapter->label(),
                            'response_hash' => $result->hash,
                            'is_stale'      => $stale,
                            'quality_status' => $quality,
                        ]
                    );
                    $written++;
                }
                $this->recordHealth($provider, 'healthy', $started, null);
            }

            foreach (array_keys($subset) as $code) {
                unset($remaining[$code]);
            }

            $row['status'] = $opt['dry_run'] ?? false ? 'dry-run' : 'ok';
            $row['currencies'] = count($subset);
            $row['note'] = 'observed ' . $result->observedAt->toDateTimeString() . ' UTC' . ($stale ? ' (STALE)' : '');
            $rows[] = $row;
        }

        return ['base' => $base, 'rows' => $rows, 'missing' => array_keys($remaining), 'written' => $written];
    }

    /** Ask for the platform base if supported; otherwise convert from the provider's base. */
    public function fetchNormalized(FxRateProvider $adapter, string $base): FxRateResult
    {
        $requestBase = $adapter->supportsBase($base) ? $base : $adapter->fallbackBase();
        $result = $adapter->fetch($requestBase);

        $rates = $result->rates;
        $rates[$result->base] = '1';

        if ($result->base !== $base) {
            $pivot = $rates[$base] ?? null;           // how many base-currency units per 1 provider-base unit
            if ($pivot === null || (float) $pivot <= 0) {
                throw new FxProviderException('base_unavailable');
            }
            $converted = [];
            foreach ($rates as $code => $rate) {
                $converted[$code] = $this->divide($rate, $pivot);
            }
            $converted[$base] = '1';
            $rates = $converted;
        }

        return new FxRateResult($base, $rates, $result->observedAt, $result->hash);
    }

    private function divide(string $a, string $b): string
    {
        $mode = enum_exists(RoundingMode::class)
            ? constant(RoundingMode::class . '::HalfUp')
            : constant(RoundingMode::class . '::HALF_UP');

        return (string) BigDecimal::of($a)->dividedBy($b, 12, $mode);
    }

    private function recordHealth(Provider $provider, string $status, int $startedNs, ?string $errorCode): void
    {
        ProviderHealthCheck::create([
            'provider_id'     => $provider->id,
            'capability'      => 'fx_rates',
            'check_type'      => 'sync',
            'status'          => $status,
            'latency_ms'      => (int) ((hrtime(true) - $startedNs) / 1_000_000),
            'safe_error_code' => $errorCode,
        ]);

        $provider->forceFill(array_filter([
            'health_status'   => $status,
            'last_success_at' => $status === 'healthy' ? now() : null,
            'last_failure_at' => $status === 'healthy' ? null : now(),
        ]))->save();
    }
}