<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostPublisher;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GoLiveBoostMapping extends Command
{
    protected $signature = 'boost:go-live {mapping} {--note= : Why this is approved (at least 10 characters)}';

    protected $description = 'Make a published, tested service visible to customers';

    public function handle(BoostPublisher $publisher): int
    {
        try {
            $serviceId = $publisher->goLive((int) $this->argument('mapping'), (string) $this->option('note'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Boost service #{$serviceId} is now live.");

        return self::SUCCESS;
    }
}
