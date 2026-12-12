<?php

namespace App\Console\Commands;

use App\Services\Providers\Proxies\ProxyApiConfig;
use App\Services\Providers\Proxies\ProxyProviderManager;
use App\Services\Providers\Proxies\ProxyProviderNotConfiguredException;
use Illuminate\Console\Command;

class CheckProxyHealth extends Command
{
    protected $signature = 'proxies:health-check';

    protected $description = 'Call each enabled proxy provider API once with a cheap authenticated request (spends nothing, prints no secrets)';

    public function handle(ProxyApiConfig $config, ProxyProviderManager $providers): int
    {
        $rows = [];

        foreach ($config->apis() as $key => $settings) {
            if (! $settings->isUsable()) {
                $rows[] = [$key, $settings->enabled ? 'yes' : 'no', 'n/a', $settings->enabled ? 'not configured' : 'disabled'];

                continue;
            }

            try {
                $healthy = $providers->for($key)->healthCheck();
                $rows[] = [$key, 'yes', 'yes', $healthy ? 'healthy' : 'FAILED'];
            } catch (ProxyProviderNotConfiguredException) {
                $rows[] = [$key, 'yes', 'yes', 'no adapter yet'];
            }
        }

        $this->table(['API', 'Enabled', 'Configured', 'Result'], $rows);

        return self::SUCCESS;
    }
}