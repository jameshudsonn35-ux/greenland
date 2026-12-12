<?php

namespace App\Console\Commands;

use App\Models\RegistrationAttempt;
use App\Models\RegistrationBlock;
use Illuminate\Console\Command;

class PruneRegistrationAttempts extends Command
{
    protected $signature = 'registration:prune-attempts {--days=90 : Keep this many days of attempts}';

    protected $description = 'Delete old registration attempts and expired automatic blocks (consent records are never deleted)';

    public function handle(): int
    {
        $cut = now()->subDays(max(7, (int) $this->option('days')));

        $attempts = RegistrationAttempt::where('created_at', '<', $cut)->delete();
        $blocks = RegistrationBlock::where('source', 'auto')->whereNotNull('expires_at')->where('expires_at', '<', now())->delete();

        $this->info("Deleted {$attempts} attempts and {$blocks} expired automatic blocks.");

        return self::SUCCESS;
    }
}