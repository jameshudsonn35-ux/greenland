<?php

namespace App\Console\Commands;

use App\Enums\BillOrderStatus;
use App\Enums\BillRefundStatus;
use App\Jobs\Bills\ProcessBillOrder;
use App\Models\BillOrder;
use App\Services\Bills\BillSettlementService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

#[Signature('bill:orders:process')]
#[Description('Queue pending bill payments and retry eligible wallet refunds')]
class ProcessBillOrders extends Command
{
    public function handle(BillSettlementService $settlement): int
    {
        $queued = 0;
        $cutoff = now()->subMinute();

        BillOrder::query()
            ->where(function (Builder $query) use ($cutoff): void {
                $query->where(function (Builder $due): void {
                    $due->whereIn('status', [
                        BillOrderStatus::Processing->value,
                        BillOrderStatus::Reconciling->value,
                        BillOrderStatus::Unknown->value,
                    ])->where(fn (Builder $time): Builder => $time
                        ->whereNull('next_check_at')
                        ->orWhere('next_check_at', '<=', now()));
                })->orWhere(fn (Builder $pending): Builder => $pending
                    ->where('status', BillOrderStatus::Pending->value)
                    ->where('created_at', '<=', $cutoff));
            })
            ->orderBy('id')
            ->chunkById(100, function ($billOrders) use (&$queued): void {
                foreach ($billOrders as $billOrder) {
                    ProcessBillOrder::dispatch((int) $billOrder->getKey());
                    $queued++;
                }
            });

        $retriedRefunds = 0;
        $retryLimit = max(1, (int) config('bill-payments.refund_retry_limit', 8));

        BillOrder::query()
            ->where('status', BillOrderStatus::Failed->value)
            ->whereIn('refund_status', [
                BillRefundStatus::Pending->value,
                BillRefundStatus::Initiated->value,
                BillRefundStatus::Failed->value,
            ])
            ->orderBy('id')
            ->chunkById(100, function ($billOrders) use ($settlement, $retryLimit, &$retriedRefunds): void {
                foreach ($billOrders as $billOrder) {
                    $attempts = (int) ($billOrder->meta['refund_attempts'] ?? 0);

                    if ($attempts >= $retryLimit) {
                        if (! isset($billOrder->meta['refund_retry_limit_reached_at'])) {
                            $billOrder->setMeta('refund_retry_limit_reached_at', now()->toIso8601String())->save();
                            Log::critical('Bill payment refund reached its automatic retry limit and requires manual review.', [
                                'bill_order_id' => $billOrder->getKey(),
                                'refund_attempts' => $attempts,
                            ]);
                        }

                        continue;
                    }

                    if ($settlement->refundFailed($billOrder)) {
                        $retriedRefunds++;
                    }
                }
            });

        $this->info("Queued {$queued} bill orders and completed {$retriedRefunds} refund retries.");

        return self::SUCCESS;
    }
}
