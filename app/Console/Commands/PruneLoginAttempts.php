<?php

namespace App\Console\Commands;

use App\Models\LoginAttempt;
use Illuminate\Console\Command;

class PruneLoginAttempts extends Command
{
    protected $signature = 'login:prune-attempts {--days=60 : Keep this many days of attempts}';

    protected $description = 'Delete old login attempt records';

    public function handle(): int
    {
        $cut = now()->subDays(max(7, (int) $this->option('days')));
        $deleted = LoginAttempt::where('created_at', '<', $cut)->delete();

        $this->info("Deleted {$deleted} login attempts older than {$cut->toDateString()}.");

        return self::SUCCESS;
    }
}