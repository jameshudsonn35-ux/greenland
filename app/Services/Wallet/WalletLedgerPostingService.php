<?php

namespace App\Services\Wallet;

use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Enums\WalletTransactionStatus;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

final class WalletLedgerPostingService
{
    public function userAccount(User $user, WalletAccountType $type, string $currency, bool $create = false): ?WalletAccount
    {
        if (! in_array($type, [WalletAccountType::UserAvailable, WalletAccountType::UserPending, WalletAccountType::UserReserved], true)) {
            throw new InvalidArgumentException('A user wallet account type is required.');
        }

        if ($create) {
            $this->assertTransaction();
        }

        $attributes = [
            'owner_type' => $user->getMorphClass(),
            'owner_id' => $user->getKey(),
            'type' => $type->value,
            'currency_code' => strtoupper($currency),
        ];

        if ($create) {
            return WalletAccount::query()->firstOrCreate($attributes, [
                'status' => 'active',
                'allow_negative' => false,
                'ledger_balance' => '0.00000000',
                'version' => 0,
            ]);
        }

        return WalletAccount::query()->where($attributes)->first();
    }

    public function systemAccount(WalletAccountType $type, string $currency): WalletAccount
    {
        $this->assertTransaction();

        if (! in_array($type, [
            WalletAccountType::OrderHold,
            WalletAccountType::PlatformFees,
            WalletAccountType::ProviderClearing,
            WalletAccountType::Refunds,
            WalletAccountType::Suspense,
        ], true)) {
            throw new InvalidArgumentException('A platform wallet account type is required.');
        }

        $currency = strtoupper($currency);
        $code = $type->value.':'.$currency;
        $account = WalletAccount::query()->firstOrCreate(['code' => $code], [
            'owner_type' => null,
            'owner_id' => null,
            'type' => $type->value,
            'currency_code' => $currency,
            'status' => 'active',
            'allow_negative' => false,
            'ledger_balance' => '0.00000000',
            'version' => 0,
        ]);

        if ($account->type !== $type->value
            || $account->currency_code !== $currency
            || $account->owner_type !== null
            || $account->owner_id !== null) {
            throw new RuntimeException("Wallet system account [{$code}] has an invalid configuration.");
        }

        return $account;
    }

    /**
     * @param  list<array{account_id:int, debit:string, credit:string, memo?:?string, entry_type?:?string}>  $lines
     * @param  array<string, mixed>  $metadata
     */
    public function post(
        string $idempotencyKey,
        WalletEntryKind $kind,
        string $currency,
        string $gross,
        string $fee,
        string $net,
        ?User $user,
        Model $reference,
        string $description,
        array $lines,
        array $metadata = [],
        ?int $reversesTransactionId = null,
    ): WalletTransaction {
        $this->assertTransaction();

        $currency = strtoupper($currency);
        $grossAmount = MoneyMath::decimal($gross);
        $feeAmount = MoneyMath::decimal($fee);
        $netAmount = MoneyMath::decimal($net);

        if ($grossAmount->compareTo(0) <= 0) {
            throw new InvalidArgumentException('Wallet transaction gross must be positive.');
        }

        if (preg_match('/^[A-Z0-9]{2,10}$/', $currency) !== 1 || $idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw new InvalidArgumentException('Wallet transaction identifiers are invalid.');
        }

        if ($lines === []) {
            throw new InvalidArgumentException('A wallet transaction must contain ledger entries.');
        }

        $debits = BigDecimal::zero();
        $credits = BigDecimal::zero();
        $accountDeltas = [];
        $normalizedLines = [];

        foreach ($lines as $line) {
            $accountId = (int) $line['account_id'];
            $debit = MoneyMath::decimal($line['debit']);
            $credit = MoneyMath::decimal($line['credit']);

            if ($accountId < 1 || $debit->isNegative() || $credit->isNegative() || $debit->isZero() === $credit->isZero()) {
                throw new InvalidArgumentException('Each wallet ledger entry must contain exactly one positive debit or credit.');
            }

            $debits = $debits->plus($debit);
            $credits = $credits->plus($credit);
            $accountDeltas[$accountId] ??= BigDecimal::of('0');
            $accountDeltas[$accountId] = $accountDeltas[$accountId]->plus($credit)->minus($debit);
            $normalizedLines[] = [
                'account_id' => $accountId,
                'debit' => (string) $debit,
                'credit' => (string) $credit,
                'memo' => $line['memo'] ?? null,
                'entry_type' => $line['entry_type'] ?? $kind->value,
            ];
        }

        if ($debits->compareTo($credits) !== 0
            || $debits->compareTo($grossAmount) !== 0
            || $netAmount->plus($feeAmount)->compareTo($grossAmount) !== 0) {
            throw new InvalidArgumentException('Wallet ledger debits and credits must balance.');
        }

        $accountIds = array_keys($accountDeltas);
        sort($accountIds);
        $payloadHash = hash('sha256', json_encode([
            'type' => $kind->value,
            'currency' => $currency,
            'gross' => (string) $grossAmount,
            'fee' => (string) $feeAmount,
            'net' => (string) $netAmount,
            'user_id' => $user?->getKey(),
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
            'lines' => $normalizedLines,
        ], JSON_THROW_ON_ERROR));
        $accounts = WalletAccount::query()
            ->whereIn('id', $accountIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (WalletAccount $account): int => (int) $account->getKey());

        if ($accounts->count() !== count($accountIds)) {
            throw new RuntimeException('A wallet ledger account no longer exists.');
        }

        $existing = WalletTransaction::query()
            ->where('idempotency_key', $idempotencyKey)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            if ($existing->status !== WalletTransactionStatus::Posted
                || ($existing->metadata['payload_hash'] ?? null) !== $payloadHash) {
                throw new RuntimeException('Wallet transaction idempotency key was reused with different data.');
            }

            return $existing;
        }

        foreach ($accounts as $account) {
            if ($account->currency_code !== $currency) {
                throw new RuntimeException('Wallet ledger entries cannot cross currencies.');
            }

            if ($account->status !== 'active') {
                throw new RuntimeException('A wallet account is not active.');
            }
        }

        $ledgerTotals = WalletLedgerEntry::query()
            ->whereIn('wallet_account_id', $accountIds)
            ->selectRaw('wallet_account_id, COALESCE(SUM(credit), 0) AS credits, COALESCE(SUM(debit), 0) AS debits')
            ->groupBy('wallet_account_id')
            ->get()
            ->keyBy(fn (WalletLedgerEntry $entry): int => (int) $entry->wallet_account_id);

        foreach ($accounts as $accountId => $account) {
            $totals = $ledgerTotals->get($accountId);
            $sourceBalance = BigDecimal::of(MoneyMath::normalize($totals?->credits ?? '0'))
                ->minus(BigDecimal::of(MoneyMath::normalize($totals?->debits ?? '0')));
            $cachedBalance = BigDecimal::of(MoneyMath::normalize($account->ledger_balance));

            if ($cachedBalance->compareTo($sourceBalance) !== 0) {
                throw new RuntimeException("Wallet account [{$accountId}] does not reconcile to its ledger entries.");
            }

            $newBalance = $sourceBalance->plus($accountDeltas[$accountId]);
            $accountType = WalletAccountType::tryFrom($account->type);

            if ($newBalance->compareTo(0) < 0
                && ($accountType === WalletAccountType::UserAvailable || ! $account->allow_negative)) {
                throw new InsufficientWalletBalanceException($accountType ?? WalletAccountType::Suspense);
            }
        }

        $now = now();
        $transaction = WalletTransaction::query()->forceCreate([
            'uuid' => (string) Str::uuid(),
            'type' => $kind->value,
            'status' => WalletTransactionStatus::Posted,
            'idempotency_key' => $idempotencyKey,
            'user_id' => $user?->getKey(),
            'currency_code' => $currency,
            'gross' => (string) $grossAmount,
            'fee' => (string) $feeAmount,
            'net' => (string) $netAmount,
            'reverses_transaction_id' => $reversesTransactionId,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
            'description' => $description,
            'metadata' => array_merge($metadata, ['payload_hash' => $payloadHash]),
            'posted_at' => $now,
        ]);

        foreach ($normalizedLines as $line) {
            WalletLedgerEntry::query()->forceCreate([
                'wallet_transaction_id' => $transaction->getKey(),
                'wallet_account_id' => $line['account_id'],
                'currency_code' => $currency,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'entry_type' => $line['entry_type'],
                'memo' => $line['memo'],
                'posted_at' => $now,
                'created_at' => $now,
            ]);
        }

        foreach ($accounts as $accountId => $account) {
            $newBalance = BigDecimal::of(MoneyMath::normalize($account->ledger_balance))
                ->plus($accountDeltas[$accountId]);

            $account->forceFill([
                'ledger_balance' => (string) $newBalance,
                'version' => $account->version + 1,
            ])->save();
        }

        return $transaction;
    }

    private function assertTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Wallet ledger changes must run inside a database transaction.');
        }
    }
}
