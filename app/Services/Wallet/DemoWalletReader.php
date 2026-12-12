<?php

namespace App\Services\Wallet;

use App\Enums\WalletDirection;
use App\Enums\WalletEntryKind;
use App\Enums\WalletPeriod;
use App\Enums\WalletRowState;
use App\Enums\WalletTab;
use App\Models\User;
use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\Data\WalletOverview;
use App\Services\Wallet\Data\WalletRow;
use App\Services\Wallet\Data\WalletStats;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Sample data for design review (local and test environments only; see WalletServiceProvider).
 * Not derived from the ledger: figures here are illustrative.
 */
class DemoWalletReader implements WalletReader
{
    private const CURRENCIES = [
        'USD' => ['decimals' => 2, 'symbol' => '$'],
        'NGN' => ['decimals' => 2, 'symbol' => '₦'],
    ];

    private const BALANCES = [
        'USD' => ['available' => '1245.50', 'held' => '126.50', 'pending' => '120.00'],
        'NGN' => ['available' => '150000.00', 'held' => '0.00', 'pending' => '0.00'],
    ];

    public function overview(User $user, ?string $currency = null): WalletOverview
    {
        $code = $this->resolve($currency);
        $rows = $this->rows($code);
        $balance = self::BALANCES[$code];
        $isUsd = $code === 'USD';

        $pending = $this->money($balance['pending'], $code);

        return new WalletOverview(
            currencies: array_keys(self::CURRENCIES),
            activeCurrency: $code,
            available: $this->money($balance['available'], $code),
            held: $this->money($balance['held'], $code),
            pending: $pending,
            stats: new WalletStats(
                deposited: $this->total($rows, $code, fn (WalletRow $r) => $r->kind === WalletEntryKind::Deposit && $r->state === WalletRowState::Completed),
                withdrawn: $this->total($rows, $code, fn (WalletRow $r) => $r->kind === WalletEntryKind::Withdrawal && $r->state === WalletRowState::Completed),
                spent: $this->total($rows, $code, fn (WalletRow $r) => $r->kind === WalletEntryKind::Purchase && in_array($r->state, [WalletRowState::Completed, WalletRowState::Pending], true)),
                earned: $this->total($rows, $code, fn (WalletRow $r) => $r->kind === WalletEntryKind::Sale && $r->state === WalletRowState::Completed),
            ),
            inProgress: array_values(array_filter($rows, fn (WalletRow $r) => $r->isPending())),
            hasTransactions: $rows !== [],
            settlementDays: 3,
            showPending: $pending->isPositive(),
            estimate: $isUsd ? null : $this->money('107.14', 'USD'),
            estimateNote: $isUsd ? null : __('Indicative demo rate'),
            canDeposit: true,
            canWithdraw: $isUsd,
            withdrawNote: $isUsd ? null : __('Withdrawals in :currency are not available yet.', ['currency' => $code]),
            isDemo: true,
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
        $kinds = $tab->kinds();
        $since = $period->since();
        $page = max(1, $page);
        $perPage = max(1, $perPage);

        $filtered = collect($this->rows($this->resolve($currency)))
            ->filter(fn (WalletRow $row) => ($kinds === [] || in_array($row->kind, $kinds, true))
                && ($since === null || $row->at->greaterThanOrEqualTo($since)))
            ->sortByDesc(fn (WalletRow $row) => $row->at->getTimestamp())
            ->values();

        return new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => '/'],
        );
    }

    private function resolve(?string $currency): string
    {
        return is_string($currency) && isset(self::CURRENCIES[$currency]) ? $currency : 'USD';
    }

    private function money(string $amount, string $code): Money
    {
        $meta = self::CURRENCIES[$code];

        return Money::fromDecimal($amount, $code, $meta['decimals'], $meta['symbol']);
    }

    /** @param  list<WalletRow>  $rows */
    private function total(array $rows, string $code, Closure $filter): Money
    {
        $minor = array_sum(array_map(fn (WalletRow $r) => $r->amount->minor, array_filter($rows, $filter)));
        $meta = self::CURRENCIES[$code];

        return new Money($minor, $code, $meta['decimals'], $meta['symbol']);
    }

    /** @return list<WalletRow> */
    private function rows(string $code): array
    {
        $in = WalletDirection::In;
        $out = WalletDirection::Out;
        $done = WalletRowState::Completed;
        $wait = WalletRowState::Pending;

        if ($code === 'NGN') {
            return [
                $this->row($code, 26, WalletEntryKind::Deposit, $in, $done, 'TX-77012', __('Wallet deposit'), 'Bank transfer · ****4821', '200000.00'),
                $this->row($code, 50, WalletEntryKind::Purchase, $out, $done, 'TX-77001', __('Marketplace purchase'), 'Gift card · order #GP-10520', '50000.00'),
            ];
        }

        $rows = [
            $this->row($code, 3, WalletEntryKind::Purchase, $out, $done, 'TX-99120', __('Marketplace purchase'), 'ExpressVPN Premium · order #GP-10482', '2.75'),
            $this->row($code, 5, WalletEntryKind::Purchase, $out, $wait, 'TX-99125', __('Marketplace purchase'), 'Amazon gift card $100 · order #GP-10455', '100.00', null, __('Held until you confirm')),
            $this->row($code, 20, WalletEntryKind::Sale, $in, $wait, 'TX-99104', __('Marketplace sale'), 'Telegram Premium × 3 · order #GP-10471', '63.00', '7.00', __('Not withdrawable yet')),
            $this->row($code, 30, WalletEntryKind::Deposit, $in, $done, 'TX-99088', __('Wallet deposit'), 'Bank transfer · ****4821', '500.00'),
            $this->row($code, 52, WalletEntryKind::Withdrawal, $out, $wait, 'TX-99061', __('Withdrawal'), 'PayPal · v***@mail.com', '250.00', '3.75', __('Processing')),
            $this->row($code, 77, WalletEntryKind::Refund, $in, $done, 'TX-99042', __('Refund'), 'Order #GP-10398 cancelled', '19.20'),
            $this->row($code, 101, WalletEntryKind::Purchase, $out, $done, 'TX-99015', __('Marketplace purchase'), 'Telegram Premium · order #GP-10441', '21.00'),
            $this->row($code, 120, WalletEntryKind::Deposit, $out, WalletRowState::Failed, 'TX-98990', __('Wallet deposit'), 'Card · ****1182 · payment declined', '50.00'),
            $this->row($code, 150, WalletEntryKind::Sale, $in, $done, 'TX-98971', __('Marketplace sale'), 'NordVPN Premium · order #GP-10402', '21.00', '2.10'),
            $this->row($code, 200, WalletEntryKind::Purchase, $out, WalletRowState::Reversed, 'TX-98950', __('Marketplace purchase'), 'Steam wallet card $20 · order cancelled', '19.20'),
            $this->row($code, 260, WalletEntryKind::Fee, $out, $done, 'TX-98901', __('Seller plan'), 'Professional plan · monthly', '25.00'),
            $this->row($code, 320, WalletEntryKind::Deposit, $in, $done, 'TX-98880', __('Wallet deposit'), 'Bank transfer · ****4821', '250.00'),
        ];

        // Older history, so the pager has something to page through.
        for ($i = 0; $i < 8; $i++) {
            $rows[] = $this->row(
                $code,
                600 + $i * 72,
                WalletEntryKind::Purchase,
                $out,
                $done,
                'TX-98'.(800 - $i),
                __('Marketplace purchase'),
                'Digital product · order #GP-'.(10300 - $i),
                number_format(4.5 + $i * 1.25, 2, '.', ''),
            );
        }

        return $rows;
    }

    private function row(
        string $code,
        int $hoursAgo,
        WalletEntryKind $kind,
        WalletDirection $direction,
        WalletRowState $state,
        string $ref,
        string $title,
        string $note,
        string $amount,
        ?string $fee = null,
        ?string $label = null,
    ): WalletRow {
        return new WalletRow(
            id: $ref,
            ref: $ref,
            at: CarbonImmutable::now()->subHours($hoursAgo),
            kind: $kind,
            direction: $direction,
            state: $state,
            title: $title,
            note: $note,
            amount: $this->money($amount, $code),
            fee: $fee !== null ? $this->money($fee, $code) : null,
            statusLabel: $label,
        );
    }
}