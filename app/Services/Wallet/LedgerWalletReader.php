<?php

namespace App\Services\Wallet;

use App\Enums\HoldStatus;
use App\Enums\WalletAccountType;
use App\Enums\WalletDirection;
use App\Enums\WalletEntryKind;
use App\Enums\WalletPeriod;
use App\Enums\WalletRowState;
use App\Enums\WalletTab;
use App\Enums\WalletTransactionStatus;
use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Models\OrderHold;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\Data\WalletOverview;
use App\Services\Wallet\Data\WalletRow;
use App\Services\Wallet\Data\WalletStats;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use App\Support\Money\Money;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class LedgerWalletReader implements WalletReader
{
    public function overview(User $user, ?string $currency = null): WalletOverview
    {
        $currencies = $this->currencies($user);
        $preferredCurrency = strtoupper((string) $user->display_currency);
        $requestedCurrency = strtoupper((string) $currency);
        $activeCurrency = in_array($requestedCurrency, $currencies, true)
            ? $requestedCurrency
            : (in_array($preferredCurrency, $currencies, true) ? $preferredCurrency : ($currencies[0] ?? 'USD'));
        $setting = CurrencySetting::query()->where('currency_code', $activeCurrency)->first();
        $available = $this->accountBalance($user, WalletAccountType::UserAvailable, $activeCurrency);
        $pending = $this->accountBalance($user, WalletAccountType::UserPending, $activeCurrency);
        $reserved = $this->accountBalance($user, WalletAccountType::UserReserved, $activeCurrency);
        $openHolds = $this->openSellerHolds($user, $activeCurrency);
        $held = $reserved->plus($openHolds);
        $stats = $this->stats($user, $activeCurrency);
        $inProgress = $this->inProgress($user, $activeCurrency);
        $hasTransactions = $this->hasEntries($user, $activeCurrency) || $inProgress !== [];
        $settlementHours = max(0, (int) setting('orders.auto_release_after_hours', 72));

        return new WalletOverview(
            currencies: $currencies,
            activeCurrency: $activeCurrency,
            available: $this->money((string) $available, $activeCurrency),
            held: $this->money((string) $held, $activeCurrency),
            pending: $this->money((string) $pending, $activeCurrency),
            stats: $stats,
            inProgress: $inProgress,
            hasTransactions: $hasTransactions,
            settlementDays: (int) ceil($settlementHours / 24),
            showPending: $pending->compareTo(0) > 0 || $inProgress !== [],
            canDeposit: setting_bool('deposits.enabled', false) && (bool) $setting?->enabled_for_deposit,
            canWithdraw: setting_bool('withdrawals.enabled', false) && (bool) $setting?->enabled_for_withdrawal,
            withdrawNote: setting_bool('withdrawals.enabled', false) && (bool) $setting?->enabled_for_withdrawal
                ? null
                : __('Withdrawals are not available for :currency yet.', ['currency' => $activeCurrency]),
            isDemo: false,
        );
    }

    public function history(
        User $user,
        string $currency,
        WalletTab $tab,
        WalletPeriod $period,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        $currency = strtoupper($currency);
        $accountIds = $this->accountIds($user, $currency, [WalletAccountType::UserAvailable]);
        $kinds = $tab->kinds();
        $query = DB::table('wallet_ledger_entries as entry')
            ->join('wallet_transactions as wallet_tx', 'wallet_tx.id', '=', 'entry.wallet_transaction_id')
            ->whereIn('entry.wallet_account_id', $accountIds)
            ->whereIn('wallet_tx.status', [
                WalletTransactionStatus::Posted->value,
                WalletTransactionStatus::Reversed->value,
                WalletTransactionStatus::Failed->value,
            ])
            ->when($kinds !== [], fn ($builder) => $builder->whereIn('wallet_tx.type', array_map(
                static fn (WalletEntryKind $kind): string => $kind->value,
                $kinds,
            )))
            ->when($period->since() !== null, fn ($builder) => $builder->where('entry.posted_at', '>=', $period->since()))
            ->select([
                'entry.id',
                'entry.debit',
                'entry.credit',
                'entry.posted_at',
                'wallet_tx.uuid',
                'wallet_tx.type as kind',
                'wallet_tx.status',
                'wallet_tx.description',
            ])
            ->orderByDesc('entry.posted_at')
            ->orderByDesc('entry.id');
        $total = (clone $query)->count();
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $rows = $query->forPage($page, $perPage)->get()->map(
            fn (object $row): WalletRow => $this->walletRow($row, $currency),
        );

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => url()->current()],
        );
    }

    /**
     * @return list<string>
     */
    private function currencies(User $user): array
    {
        $displayCurrencies = CurrencySetting::query()
            ->where('enabled_for_display', true)
            ->whereHas('currency', fn ($query) => $query->where('is_active', true))
            ->orderBy('currency_code')
            ->pluck('currency_code')
            ->map(static fn (string $code): string => strtoupper($code))
            ->all();

        $ownedCurrencies = WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code')
            ->map(static fn (string $code): string => strtoupper($code))
            ->all();

        $currencies = array_values(array_unique([...$displayCurrencies, ...$ownedCurrencies]));

        if ($currencies === []) {
            $default = Currency::query()->where('is_active', true)->orderBy('sort_order')->value('code');
            $currencies[] = strtoupper((string) ($default ?: 'USD'));
        }

        return $currencies;
    }

    /**
     * @param  list<WalletAccountType>  $types
     * @return list<int>
     */
    private function accountIds(User $user, string $currency, array $types): array
    {
        return WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->getKey())
            ->where('currency_code', $currency)
            ->whereIn('type', array_map(static fn (WalletAccountType $type): string => $type->value, $types))
            ->pluck('id')
            ->map(static fn (int|string $id): int => (int) $id)
            ->all();
    }

    private function accountBalance(User $user, WalletAccountType $type, string $currency): BigDecimal
    {
        $accountIds = $this->accountIds($user, $currency, [$type]);

        if ($accountIds === []) {
            return BigDecimal::of('0');
        }

        $totals = DB::table('wallet_ledger_entries')
            ->whereIn('wallet_account_id', $accountIds)
            ->selectRaw('COALESCE(SUM(credit), 0) AS credits, COALESCE(SUM(debit), 0) AS debits')
            ->first();

        return BigDecimal::of(MoneyMath::normalize($totals?->credits ?? '0'))
            ->minus(BigDecimal::of(MoneyMath::normalize($totals?->debits ?? '0')));
    }

    private function openSellerHolds(User $user, string $currency): BigDecimal
    {
        $amount = DB::table('order_holds')
            ->join('orders', 'orders.id', '=', 'order_holds.order_id')
            ->where('orders.seller_id', $user->getKey())
            ->where('order_holds.currency_code', $currency)
            ->whereIn('order_holds.status', [
                HoldStatus::Held->value,
                HoldStatus::ReleaseEligible->value,
                HoldStatus::Disputed->value,
            ])
            ->sum('order_holds.amount');

        return BigDecimal::of(MoneyMath::normalize($amount ?? '0'));
    }

    private function stats(User $user, string $currency): WalletStats
    {
        $accountIds = $this->accountIds($user, $currency, [WalletAccountType::UserAvailable]);
        $zero = '0';

        if ($accountIds === []) {
            return new WalletStats(
                deposited: $this->money($zero, $currency),
                withdrawn: $this->money($zero, $currency),
                spent: $this->money($zero, $currency),
                earned: $this->money($zero, $currency),
            );
        }

        $totals = DB::table('wallet_ledger_entries as entry')
            ->join('wallet_transactions as wallet_tx', 'wallet_tx.id', '=', 'entry.wallet_transaction_id')
            ->whereIn('entry.wallet_account_id', $accountIds)
            ->where('wallet_tx.status', WalletTransactionStatus::Posted->value)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN wallet_tx.type = ? THEN entry.credit ELSE 0 END), 0) AS deposited,
                COALESCE(SUM(CASE WHEN wallet_tx.type = ? THEN entry.debit ELSE 0 END), 0) AS withdrawn,
                COALESCE(SUM(CASE WHEN wallet_tx.type = ? THEN entry.debit ELSE 0 END), 0) AS spent,
                COALESCE(SUM(CASE WHEN wallet_tx.type = ? THEN entry.credit ELSE 0 END), 0) AS earned',
                [
                    WalletEntryKind::Deposit->value,
                    WalletEntryKind::Withdrawal->value,
                    WalletEntryKind::Purchase->value,
                    WalletEntryKind::Sale->value,
                ],
            )
            ->first();

        return new WalletStats(
            deposited: $this->money(MoneyMath::normalize($totals?->deposited ?? $zero), $currency),
            withdrawn: $this->money(MoneyMath::normalize($totals?->withdrawn ?? $zero), $currency),
            spent: $this->money(MoneyMath::normalize($totals?->spent ?? $zero), $currency),
            earned: $this->money(MoneyMath::normalize($totals?->earned ?? $zero), $currency),
        );
    }

    /**
     * @return list<WalletRow>
     */
    private function inProgress(User $user, string $currency): array
    {
        return OrderHold::query()
            ->with('order:id,order_number')
            ->where('currency_code', $currency)
            ->where('amount', '>', 0)
            ->whereIn('status', [
                HoldStatus::Held->value,
                HoldStatus::ReleaseEligible->value,
                HoldStatus::Disputed->value,
            ])
            ->whereHas('order', fn ($query) => $query->where('seller_id', $user->getKey()))
            ->latest('held_at')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (OrderHold $hold): WalletRow => new WalletRow(
                id: 'hold-'.$hold->getKey(),
                ref: (string) $hold->order->order_number,
                at: $hold->held_at ?? $hold->created_at ?? now(),
                kind: WalletEntryKind::Sale,
                direction: WalletDirection::In,
                state: WalletRowState::Pending,
                title: __('Marketplace sale'),
                note: __('Held until order completion'),
                amount: $this->money(MoneyMath::normalize($hold->amount), $currency),
            ))
            ->all();
    }

    private function hasEntries(User $user, string $currency): bool
    {
        $accountIds = $this->accountIds($user, $currency, [
            WalletAccountType::UserAvailable,
            WalletAccountType::UserPending,
            WalletAccountType::UserReserved,
        ]);

        return $accountIds !== [] && DB::table('wallet_ledger_entries')->whereIn('wallet_account_id', $accountIds)->exists();
    }

    private function walletRow(object $row, string $currency): WalletRow
    {
        $kind = WalletEntryKind::tryFrom((string) $row->kind) ?? WalletEntryKind::Other;
        $status = WalletTransactionStatus::tryFrom((string) $row->status);
        $state = match ($status) {
            WalletTransactionStatus::Posted => WalletRowState::Completed,
            WalletTransactionStatus::Reversed => WalletRowState::Reversed,
            WalletTransactionStatus::Failed => WalletRowState::Failed,
            default => WalletRowState::Pending,
        };
        $debit = MoneyMath::decimal(MoneyMath::normalize($row->debit));
        $credit = MoneyMath::decimal(MoneyMath::normalize($row->credit));
        $incoming = $credit->compareTo($debit) > 0;
        $amount = $incoming ? $credit : $debit;

        return new WalletRow(
            id: (string) $row->uuid,
            ref: (string) $row->uuid,
            at: CarbonImmutable::parse($row->posted_at),
            kind: $kind,
            direction: $incoming ? WalletDirection::In : WalletDirection::Out,
            state: $state,
            title: (string) ($row->description ?: $kind->label()),
            note: (string) $row->uuid,
            amount: $this->money((string) $amount, $currency),
        );
    }

    private function money(string $amount, string $currency): Money
    {
        $details = MoneyFormatter::currency($currency);

        return Money::fromDecimal(
            MoneyMath::normalize($amount),
            $currency,
            max(0, min(Money::MAX_DECIMALS, (int) $details->decimals)),
            $details->symbol,
        );
    }
}
