<?php

namespace App\Services\Withdrawals;

use App\Models\User;
use App\Notifications\WithdrawalNotification;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Staff decisions. A withdrawal over the dual threshold needs two DIFFERENT admins. */
final class WithdrawalApprovalService
{
    public function __construct(private readonly WithdrawalLedger $ledger) {}

    /** @return array{queued: bool, row: object}
     * @throws WithdrawalException */
    public function approve(string $uuid, int $adminId, string $note): array
    {
        $this->assertNote($note);

        $queued = DB::transaction(function () use ($uuid, $adminId): bool {
            $w = $this->pending($uuid);
            $snapshot = JsonColumn::decode($w->destination_snapshot);
            $account = DB::table('payout_accounts')->where('id', $w->payout_account_id)->lockForUpdate()->first();

            if (! $account || $account->status !== 'verified' || $account->fingerprint !== ($snapshot['fingerprint'] ?? null)) {
                throw WithdrawalException::message(__('The payout account changed or is no longer verified. Reject this withdrawal.'));
            }

            if (! (bool) data_get($snapshot, 'policy.dual', false)) {
                $this->queue($w, ['approved_by' => $adminId, 'approved_at' => now()]);

                return true;
            }

            if ($w->approved_by === null) {
                DB::table('withdrawals')->where('id', $w->id)->update([
                    'approved_by' => $adminId, 'approved_at' => now(), 'review_reason' => 'awaiting_second_approval', 'updated_at' => now(),
                ]);

                return false;
            }

            if ((int) $w->approved_by === $adminId) {
                throw WithdrawalException::message(__('A second, different admin must give the second approval.'));
            }

            $this->queue($w, ['second_approved_by' => $adminId]);

            return true;
        }, 3);

        activity('withdrawals')->withProperties(['withdrawal' => $uuid, 'admin_id' => $adminId, 'note' => $note, 'queued' => $queued])->log('withdrawal.approved');
        $row = DB::table('withdrawals')->where('uuid', $uuid)->first();

        if ($queued) {
            $this->notify((int) $row->user_id, WithdrawalNotification::forWithdrawal('approved', $row));
        }

        return ['queued' => $queued, 'row' => $row];
    }

    /** @throws WithdrawalException */
    public function reject(string $uuid, int $adminId, string $reason): object
    {
        $this->assertNote($reason);

        DB::transaction(function () use ($uuid, $reason): void {
            $w = $this->pending($uuid);
            $this->ledger->release($w, User::query()->findOrFail($w->user_id), 'rejected');
            DB::table('withdrawals')->where('id', $w->id)->update([
                'status' => 'rejected', 'risk_state' => 'flagged', 'review_reason' => mb_substr($reason, 0, 250), 'updated_at' => now(),
            ]);
        }, 3);

        activity('withdrawals')->withProperties(['withdrawal' => $uuid, 'admin_id' => $adminId, 'reason' => $reason])->log('withdrawal.rejected');
        $row = DB::table('withdrawals')->where('uuid', $uuid)->first();
        $this->notify((int) $row->user_id, WithdrawalNotification::forWithdrawal('rejected', $row));

        return $row;
    }

    private function pending(string $uuid): object
    {
        $w = DB::table('withdrawals')->where('uuid', $uuid)->lockForUpdate()->first();

        if (! $w || $w->status !== 'pending_review') {
            throw WithdrawalException::message(__('That withdrawal is not waiting for review.'));
        }

        return $w;
    }

    /** @param array<string, mixed> $extra */
    private function queue(object $w, array $extra): void
    {
        DB::table('withdrawals')->where('id', $w->id)->update($extra + ['status' => 'queued', 'risk_state' => 'cleared', 'review_reason' => null, 'updated_at' => now()]);
    }

    private function assertNote(string $note): void
    {
        if (mb_strlen(trim($note)) < 10) {
            throw WithdrawalException::message(__('Give a note of at least 10 characters for the audit log.'));
        }
    }

    private function notify(int $userId, WithdrawalNotification $notification): void
    {
        try {
            User::query()->find($userId)?->notify($notification);
        } catch (Throwable $e) {
            report($e);
        }
    }
}