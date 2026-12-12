<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Services\Withdrawals\PayoutAccountService;
use App\Services\Withdrawals\WithdrawalException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyPayoutAccount extends Command
{
    protected $signature = 'payout-accounts:verify {id? : Account id (omit to list waiting accounts)} {--admin= : Your admin email} {--note= : What you checked (at least 10 characters)}';

    protected $description = 'Manually verify a payout account. Gateway name checks replace this in stage W2.';

    public function handle(PayoutAccountService $service): int
    {
        if ($this->argument('id') === null) {
            $rows = DB::table('payout_accounts')->whereIn('status', ['unverified', 'verification_pending'])->whereNull('deleted_at')->orderBy('id')->get();
            $this->table(['ID', 'User', 'Account', 'Holder', 'Currency', 'Added'], $rows->map(fn ($a) => [$a->id, $a->user_id, $a->masked_display, $a->account_holder_name, $a->currency_code, $a->created_at])->all());

            return self::SUCCESS;
        }

        $admin = Admin::query()->where('email', (string) $this->option('admin'))->first();

        if (! $admin) {
            $this->error('Pass --admin=your@admin.email');

            return self::FAILURE;
        }

        try {
            $service->verify((int) $this->argument('id'), (int) $admin->getKey(), (string) $this->option('note'));
        } catch (WithdrawalException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Account verified. It can be used once its security waiting time has passed.');

        return self::SUCCESS;
    }
}