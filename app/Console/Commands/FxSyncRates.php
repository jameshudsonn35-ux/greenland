<?php

namespace App\Console\Commands;

use App\Services\Fx\FxProviderRegistry;
use App\Services\Fx\FxRateSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class FxSyncRates extends Command
{
    protected $signature = 'fx:sync-rates
        {--provider= : Use only this provider slug (e.g. frankfurter)}
        {--currencies= : Only these codes, comma separated (e.g. NGN,EUR,GBP)}
        {--no-fallback : Only the first provider, no fallback chain}
        {--force : Ignore the minimum refresh interval}
        {--dry-run : Fetch and show, but write nothing}
        {--list : Show the provider chain and exit}';

    protected $description = 'Fetch reference exchange rates from the default provider (with fallbacks) and store snapshots';

    public function handle(FxRateSyncService $service, FxProviderRegistry $registry): int
    {
        if ($this->option('list')) {
            $this->table(['#', 'Provider', 'Default', 'Key set', 'Min interval (min)', 'Health'],
                $registry->chain(null, true)->map(fn ($e, $i) => [
                    $i + 1, $e['provider']->slug, $e['capability']->is_default ? 'yes' : '',
                    $e['adapter']->isConfigured() ? 'yes' : 'NO', $e['adapter']->minIntervalMinutes(), $e['provider']->health_status,
                ])->all());

            return self::SUCCESS;
        }

        $lock = Cache::lock('fx:sync-rates', 600);
        if (! $lock->get()) {
            $this->warn('Another fx:sync-rates run is in progress. Exiting.');

            return self::SUCCESS;
        }

        try {
            $report = $service->sync([
                'provider'    => $this->option('provider') ?: null,
                'currencies'  => $this->option('currencies') ? array_filter(array_map('trim', explode(',', $this->option('currencies')))) : [],
                'no_fallback' => (bool) $this->option('no-fallback'),
                'force'       => (bool) $this->option('force'),
                'dry_run'     => (bool) $this->option('dry-run'),
            ]);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }

        $this->info("Base currency: {$report['base']}");
        $this->table(['Provider', 'Status', 'Currencies', 'Note'], array_map(fn ($r) => [$r['provider'], $r['status'], $r['currencies'], $r['note']], $report['rows']));

        if ($report['missing']) {
            $this->warn('No provider supplied: ' . implode(', ', $report['missing']));
            $this->line('Enable another provider (add its key to .env) or check the currency code.');
        }

        $this->info($this->option('dry-run') ? 'Dry run: nothing written.' : "Snapshots written or updated: {$report['written']}");

        return ($report['written'] > 0 || $this->option('dry-run') || collect($report['rows'])->contains('status', 'fresh'))
            ? self::SUCCESS : self::FAILURE;
    }
}