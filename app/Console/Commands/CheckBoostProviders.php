<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostProviderException;
use App\Services\Boost\BoostProviderManager;
use Illuminate\Console\Command;

class CheckBoostProviders extends Command
{
    protected $signature = 'boost:check-providers {--provider= : Check only this provider slug}';

    protected $description = 'Read-only check of each engagement provider: configuration, balance and catalogue size';

    public function handle(BoostProviderManager $manager): int
    {
        $only = (string) $this->option('provider');
        $candidates = array_values(array_filter($manager->candidates(), fn ($c) => $only === '' || $c->slug === $only));

        if ($candidates === []) {
            $this->warn('No enabled provider has the engagement capability. Seed ProviderCatalogSeeder first.');

            return self::FAILURE;
        }

        $rows = [];
        $failed = false;

        foreach ($candidates as $c) {
            $label = $c->slug.($c->is_default ? ' (default)' : '');

            if (! $manager->isConfigured($c->slug)) {
                $rows[] = [$label, 'not configured', '-', '-', 'Check provider account credential references and configure their environment values.'];

                continue;
            }

            try {
                $provider = $manager->provider($c->slug);
                $balance = $provider->balance();
                $services = $provider->services();
                $plain = count(array_filter($services, fn ($s) => $s->isPlain()));
                $rows[] = [$label, 'ok', $balance->currency.' '.$balance->amount, count($services)." ({$plain} plain)", ''];
            } catch (BoostProviderException $e) {
                $failed = true;
                $rows[] = [$label, 'FAILED ('.$e->kind.')', '-', '-', $e->getMessage()];
            }
        }

        $this->table(['Provider', 'Status', 'Balance', 'Services', 'Note'], $rows);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}