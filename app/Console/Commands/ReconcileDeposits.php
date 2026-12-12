<?php

namespace App\Console\Commands;

use App\Models\Deposit;
use App\Services\Deposits\DepositVerifier;
use Illuminate\Console\Command;
use Throwable;

class ReconcileDeposits extends Command
{
    protected $signature = 'deposits:reconcile {--limit= : Maximum deposits to check}';

    protected $description = 'Verify unfinished deposits with their gateway (lost webhooks, late payments) and expire unpaid ones';

    public function handle(DepositVerifier $verifier): int
    {
        $limit = max(1, (int) ($this->option('limit') ?: config('deposits.verify.batch', 100)));
        $grace = max(1, (int) config('deposits.late_payment_hours', 24));
        $wait = max(0, (int) config('deposits.verify.reconcile_after_minutes', 3));

        $deposits = Deposit::query()
            ->whereNotNull('provider_reference')->whereNotNull('payment_gateway_id')
            ->where('created_at', '<', now()->subMinutes($wait))
            ->where(fn ($q) => $q->whereIn('status', ['created', 'awaiting_payment', 'pending_verification'])
                ->orWhere(fn ($e) => $e->where('status', 'expired')->where('expires_at', '>', now()->subHours($grace))))
            ->orderBy('id')->limit($limit)->get();

        $confirmed = 0;
        $errors = 0;

        foreach ($deposits as $deposit) {
            try {
                if ($verifier->verify($deposit, 'reconcile')->status === 'confirmed') {
                    $confirmed++;
                }
            } catch (Throwable $e) {
                $errors++;
                report($e);
            }
        }

        $review = Deposit::query()->where('status', 'under_review')->count();
        $this->line(sprintf('checked %d, newly confirmed %d, errors %d, waiting for staff review %d', $deposits->count(), $confirmed, $errors, $review));

        if ($review > 0) {
            $this->warn("{$review} deposit(s) are under review: the verified payment did not match the expected amount.");
        }

        return self::SUCCESS;
    }
}