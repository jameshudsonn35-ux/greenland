<?php

namespace App\Console\Commands;

use App\Services\Providers\Proxies\ProxyApiConfig;
use Illuminate\Console\Command;

class CheckProxyConfig extends Command
{
    protected $signature = 'proxies:check-config';

    protected $description = 'Show which proxy provider APIs are enabled and configured (never prints secret values)';

    public function handle(ProxyApiConfig $config): int
    {
        $rows = [];

        foreach ($config->apis() as $key => $settings) {
            $rows[] = [
                $key,
                $settings->enabled ? 'yes' : 'no',
                $settings->isConfigured() ? 'yes' : 'no',
                $settings->missingEnvNames() === [] ? '-' : implode(', ', $settings->missingEnvNames()),
            ];
        }

        $this->table(['API', 'Enabled', 'Configured', 'Missing'], $rows);

        return self::SUCCESS;
    }
}