<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostCatalogSync;
use App\Services\Boost\BoostProviderManager;
use Illuminate\Console\Command;
use RuntimeException;

class SyncBoostCatalog extends Command
{
    protected $signature = 'boost:sync-catalog {provider? : Provider slug (default: every configured provider)} {--dry-run : Show what would change without writing} {--force : Skip the safety stop when many services vanish}';

    protected $description = 'Import provider services as draft mappings and keep published ones in step with provider cost';

    public function handle(BoostProviderManager $manager, BoostCatalogSync $sync): int
    {
        $slugs = $this->argument('provider') !== null
            ? [(string) $this->argument('provider')]
            : array_values(array_map(fn ($c) => $c->slug, array_filter($manager->candidates(), fn ($c) => $manager->isConfigured($c->slug))));

        if ($slugs === []) {
            $this->warn('No configured engagement provider. Set the BOOST_* keys in .env and run boost:check-providers.');

            return self::FAILURE;
        }

        $rows = [];
        $failed = false;

        foreach ($slugs as $slug) {
            try {
                $s = $sync->run($slug, (bool) $this->option('dry-run'), (bool) $this->option('force'));
                $rows[] = [$slug, 'ok', $s['created'], $s['updated'], $s['unchanged'], $s['deactivated'], $s['skipped'], $s['repriced'], $s['price_blocked']];
            } catch (RuntimeException $e) {
                $failed = true;
                $this->error("{$slug}: ".$e->getMessage());
                $rows[] = [$slug, 'FAILED', '-', '-', '-', '-', '-', '-', '-'];
            }
        }

        $this->table(['Provider', 'Status', 'New', 'Changed', 'Same', 'Deactivated', 'Skipped (not plain)', 'Repriced', 'Price blocked'], $rows);

        if ($this->option('dry-run')) {
            $this->comment('Dry run: nothing was written.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}