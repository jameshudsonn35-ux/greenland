<?php

namespace App\Console\Commands;

use App\Models\ProviderHealthCheck;
use App\Models\Setting;
use App\Services\Fx\FxProviderException;
use App\Services\Fx\FxProviderRegistry;
use Illuminate\Console\Command;

class FxHealthCheck extends Command
{
    protected $signature = 'fx:health-check';

    protected $description = 'Ping each enabled exchange-rate provider and record health (no rates are stored)';

    public function handle(FxProviderRegistry $registry): int
    {
        $base = strtoupper((string) Setting::get('fx.base_currency', config('fx.base_currency')));
        $rows = [];

        foreach ($registry->chain(null, true) as $entry) {
            $provider = $entry['provider'];
            $adapter = $entry['adapter'];

            if (! $adapter->isConfigured()) {
                $rows[] = [$provider->slug, 'skipped', '-', 'no API key in .env'];
                continue;
            }

            $started = hrtime(true);
            try {
                $adapter->fetch($adapter->supportsBase($base) ? $base : $adapter->fallbackBase());
                $status = 'healthy';
                $code = null;
            } catch (FxProviderException $e) {
                $status = $e->isCredentialError() ? 'credentials_invalid' : 'unavailable';
                $code = $e->safeCode;
            }
            $ms = (int) ((hrtime(true) - $started) / 1_000_000);

            ProviderHealthCheck::create([
                'provider_id' => $provider->id, 'capability' => 'fx_rates', 'check_type' => 'ping',
                'status' => $status, 'latency_ms' => $ms, 'safe_error_code' => $code,
            ]);
            $provider->forceFill(array_filter([
                'health_status'   => $status,
                'last_success_at' => $status === 'healthy' ? now() : null,
                'last_failure_at' => $status === 'healthy' ? null : now(),
            ]))->save();

            $rows[] = [$provider->slug, $status, $ms . ' ms', $code ?? ''];
        }

        $this->table(['Provider', 'Status', 'Latency', 'Error'], $rows);

        return self::SUCCESS;
    }
}