<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Services\Withdrawals\WithdrawalApprovalService;
use App\Services\Withdrawals\WithdrawalException;
use Illuminate\Console\Command;

class ApproveWithdrawal extends Command
{
    protected $signature = 'withdrawals:approve {uuid} {--admin= : Your admin email} {--note= : Why (at least 10 characters)}';

    protected $description = 'Approve a withdrawal. Large ones need two different admins.';

    public function handle(WithdrawalApprovalService $service): int
    {
        $admin = Admin::query()->where('email', (string) $this->option('admin'))->first();

        if (! $admin) {
            $this->error('Pass --admin=your@admin.email');

            return self::FAILURE;
        }

        try {
            $result = $service->approve((string) $this->argument('uuid'), (int) $admin->getKey(), (string) $this->option('note'));
        } catch (WithdrawalException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($result['queued'] ? 'Approved and queued for payout.' : 'First approval recorded. A second, different admin must approve.');

        return self::SUCCESS;
    }
}