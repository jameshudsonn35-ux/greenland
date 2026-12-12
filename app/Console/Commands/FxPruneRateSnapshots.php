<?php

namespace App\Console\Commands;

use App\Models\FxRateSnapshot;
use App\Models\ProviderHealthCheck;
use Illuminate\Console\Command;

class FxPruneRateSnapshots extends Command
{
    protected $signature = 'fx:prune-rate-snapshots {--days=90 : Keep this many days}';

    protected $description = 'Delete old rate snapshots and health checks (transaction quotes keep their own rate)';

    public function handle(): int
    {
        $cut = now()->subDays(max(7, (int) $this->option('days')));

        $a = FxRateSnapshot::where('fetched_at', '<', $cut)->delete();
        $b = ProviderHealthCheck::where('checked_at', '<', $cut)->delete();

        $this->info("Deleted {$a} snapshots and {$b} health checks older than {$cut->toDateString()}.");

        return self::SUCCESS;
    }
}
