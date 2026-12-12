<?php

namespace App\Services\Withdrawals;

use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\Wallet\InsufficientWalletBalanceException;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Marketplace\MoneyMath;
use RuntimeException;

/** The only code that moves wallet money for a withdrawal. Every method must run inside a DB transaction. */
final class WithdrawalLedger
{
    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    /** Moves the full requested amount from available to reserved. Refused if the balance is too low. */
    public function reserve(object $w, User $user): WalletTransaction
    {
        $currency = strtoupper((string) $w->currency_code);
        [$gross, $fee, $net] = $this->amounts($w);
        $available = $this->ledger->userAccount($user, WalletAccountType::UserAvailable, $currency)
            ?? throw new InsufficientWalletBalanceException(WalletAccountType::UserAvailable);
        $reserved = $this->ledger->userAccount($user, WalletAccountType::UserReserved, $currency, create: true);

        return $this->ledger->post(
            idempotencyKey: 'withdrawal-reserve:'.$w->uuid,
            kind: WalletEntryKind::Withdrawal,
            currency: $currency,
            gross: $gross, fee: $fee, net: $net,
            user: $user, reference: $this->model($w),
            description: __('Withdrawal :ref requested', ['ref' => $this->ref($w)]),
            lines: [
                ['account_id' => (int) $available->getKey(), 'debit' => $gross, 'credit' => '0', 'memo' => __('Withdrawal requested')],
                ['account_id' => (int) $reserved->getKey(), 'debit' => '0', 'credit' => $gross, 'memo' => __('Held for withdrawal :ref', ['ref' => $this->ref($w)])],
            ],
            metadata: ['withdrawal_uuid' => $w->uuid, 'step' => 'reserve'],
        );
    }

    /** Gives the reserved money back (canceled or rejected). Idempotent per withdrawal. */
    public function release(object $w, User $user, string $reason): WalletTransaction
    {
        $currency = strtoupper((string) $w->currency_code);
        [$gross, $fee, $net] = $this->amounts($w);
        $available = $this->ledger->userAccount($user, WalletAccountType::UserAvailable, $currency, create: true);
        $reserved = $this->ledger->userAccount($user, WalletAccountType::UserReserved, $currency)
            ?? throw new RuntimeException('The reserved wallet account for a withdrawal no longer exists.');

        return $this->ledger->post(
            idempotencyKey: 'withdrawal-release:'.$w->uuid,
            kind: WalletEntryKind::Adjustment,
            currency: $currency,
            gross: $gross, fee: '0', net: $gross,
            user: $user, reference: $this->model($w),
            description: __('Withdrawal :ref returned to your wallet', ['ref' => $this->ref($w)]),
            lines: [
                ['account_id' => (int) $reserved->getKey(), 'debit' => $gross, 'credit' => '0', 'memo' => __('Withdrawal :ref released', ['ref' => $this->ref($w)])],
                ['account_id' => (int) $available->getKey(), 'debit' => '0', 'credit' => $gross, 'memo' => __('Withdrawal returned')],
            ],
            metadata: ['withdrawal_uuid' => $w->uuid, 'step' => 'release', 'reason' => $reason],
            reversesTransactionId: $w->reserve_transaction_id ? (int) $w->reserve_transaction_id : null,
        );
    }

    /** @return array{0: string, 1: string, 2: string} gross, fee, net */
    private function amounts(object $w): array
    {
        return [
            MoneyMath::normalize((string) $w->requested_amount),
            MoneyMath::normalize((string) $w->fee_amount),
            MoneyMath::normalize((string) $w->net_amount),
        ];
    }

    private function model(object $w): Withdrawal
    {
        return Withdrawal::query()->findOrFail($w->id);
    }

    private function ref(object $w): string
    {
        return strtoupper(substr((string) $w->uuid, 0, 8));
    }
}