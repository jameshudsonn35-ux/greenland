<?php

namespace App\Console\Commands;

use App\Support\Marketplace\JsonColumn;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReviewWithdrawals extends Command
{
    protected $signature = 'withdrawals:review {--status=pending_review} {--limit=50}';

    protected $description = 'List withdrawals waiting for staff review';

    public function handle(): int
    {
        $rows = DB::table('withdrawals')->where('status', (string) $this->option('status'))
            ->orderBy('id')->limit(max(1, min(200, (int) $this->option('limit'))))->get();

        if ($rows->isEmpty()) {
            $this->info('Nothing to review.');

            return self::SUCCESS;
        }

        $this->table(
            ['UUID', 'User', 'Amount', 'Fee', 'Net', 'Account', 'Reasons', 'Dual', 'Approvals', 'Requested'],
            $rows->map(function ($w) {
                $s = JsonColumn::decode($w->destination_snapshot);

                return [
                    $w->uuid, $w->user_id, $w->currency_code.' '.(float) $w->requested_amount, (float) $w->fee_amount, (float) $w->net_amount,
                    $s['masked_display'] ?? '-', $w->review_reason ?: '-', data_get($s, 'policy.dual') ? 'yes' : 'no',
                    ($w->approved_by ? '1' : '0').'/'.(data_get($s, 'policy.dual') ? '2' : '1'), $w->created_at,
                ];
            })->all(),
        );

        return self::SUCCESS;
    }
}