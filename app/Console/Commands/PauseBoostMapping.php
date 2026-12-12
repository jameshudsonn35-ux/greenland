<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostPublisher;
use Illuminate\Console\Command;
use InvalidArgumentException;

class PauseBoostMapping extends Command
{
    protected $signature = 'boost:pause {mapping} {--note= : Why (at least 10 characters)}';

    protected $description = 'Hide a service from customers. Orders already in progress continue.';

    public function handle(BoostPublisher $publisher): int
    {
        try {
            $publisher->pause((int) $this->argument('mapping'), (string) $this->option('note'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Mapping {$this->argument('mapping')} is paused.");

        return self::SUCCESS;
    }
}