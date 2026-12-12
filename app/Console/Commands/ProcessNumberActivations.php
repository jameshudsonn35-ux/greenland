<?php

namespace App\Console\Commands;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberRefundState;
use App\Enums\OrderStatus;
use App\Jobs\Numbers\PollNumberActivation;
use App\Jobs\Numbers\ProvisionNumberActivation;
use App\Models\NumberActivation;
use App\Services\Numbers\NumberSettlementService;
use Illuminate\Console\Command;

class ProcessNumberActivations extends Command
{
    protected $signature = 'numbers:process';

    protected $description = 'Recover lost provisioning/polling jobs and retry refunds that did not complete.';

    public function handle(NumberSettlementService $settlement): int
    {
        // 1. Provisioning jobs that were lost (worker down). The job itself refuses to resubmit unclear orders.
        NumberActivation::query()
            ->whereIn('status', [NumberActivationStatus::Pending->value, NumberActivationStatus::Requesting->value])
            ->where('updated_at', '<', now()->subMinutes(2))
            ->limit(100)->pluck('id')
            ->each(fn (int $id) => ProvisionNumberActivation::dispatch($id));

        // 2. Polling chains that stopped.
        NumberActivation::query()->dueForPolling()
            ->where(fn ($q) => $q->whereNull('next_poll_at')->orWhere('next_poll_at', '<', now()->subSeconds(30)))
            ->limit(200)->pluck('id')
            ->each(fn (int $id) => PollNumberActivation::dispatch($id));

        NumberActivation::query()->overdue()->limit(200)->pluck('id')
            ->each(fn (int $id) => PollNumberActivation::dispatch($id));

        // 3. Unsuccessful orders whose refund did not complete (the order is still Paid).
        $reasons = [
            NumberActivationStatus::Expired->value => 'number_expired_no_code',
            NumberActivationStatus::Failed->value => 'number_not_allocated',
            NumberActivationStatus::Cancelled->value => 'number_cancelled_no_code',
        ];

        NumberActivation::query()
            ->whereIn('status', array_keys($reasons))
            ->whereIn('refund_state', [
                NumberRefundState::NotApplicable->value,
                NumberRefundState::Pending->value,
                NumberRefundState::Failed->value,
                NumberRefundState::Initiated->value,
            ])
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Paid->value))
            ->where('updated_at', '<', now()->subMinute())
            ->limit(50)->get()
            ->each(fn (NumberActivation $a) => $settlement->refundUndelivered($a, $reasons[$a->status->value]));

        return self::SUCCESS;
    }
}