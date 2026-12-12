<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Services\Withdrawals\WithdrawalApprovalService;
use App\Services\Withdrawals\WithdrawalException;
use Illuminate\Console\Command;

class RejectWithdrawal extends Command
{
    protected $signature = 'withdrawals:reject {uuid} {--admin= : Your admin email} {--reason= : Why (at least 10 characters)}';

    protected $description = 'Reject a withdrawal and return the money to the wallet';

    public function handle(WithdrawalApprovalService $service): int
    {
        $admin = Admin::query()->where('email', (string) $this->option('admin'))->first();

        if (! $admin) {
            $this->error('Pass --admin=your@admin.email');

            return self::FAILURE;
        }

        try {
            $service->reject((string) $this->argument('uuid'), (int) $admin->getKey(), (string) $this->option('reason'));
        } catch (WithdrawalException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Rejected. The reserved money was returned to the wallet.');

        return self::SUCCESS;
    }
}