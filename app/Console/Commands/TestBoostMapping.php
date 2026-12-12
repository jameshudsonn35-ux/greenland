<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostPublisher;
use Illuminate\Console\Command;
use InvalidArgumentException;

class TestBoostMapping extends Command
{
    protected $signature = 'boost:test {mapping} {result : pass or fail} {--note= : What you tested (at least 10 characters)}';

    protected $description = 'Record the outcome of a real test order for a mapping';

    public function handle(BoostPublisher $publisher): int
    {
        $result = strtolower((string) $this->argument('result'));

        if (! in_array($result, ['pass', 'fail'], true)) {
            $this->error('The result must be "pass" or "fail".');

            return self::FAILURE;
        }

        try {
            $publisher->markTested((int) $this->argument('mapping'), $result === 'pass', (string) $this->option('note'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Mapping {$this->argument('mapping')} marked as test {$result}.");

        return self::SUCCESS;
    }
}