<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostOrderSync;
use Illuminate\Console\Command;

class SyncBoostOrders extends Command
{
    protected $signature = 'boost:sync-orders {--budget=50 : Seconds to spend polling}';

    protected $description = 'Poll providers for order progress, settle finished orders and flag anything that needs staff attention';

    public function handle(BoostOrderSync $sync): int
    {
        $s = $sync->run(max(5, min(55, (int) $this->option('budget'))));

        $this->line(sprintf('polled %d, errors %d, flagged for review %d, re-dispatched %d, refills updated %d', $s['polled'], $s['errors'], $s['flagged'], $s['redispatched'], $s['refills']));

        return self::SUCCESS;
    }
}