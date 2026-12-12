<?php

namespace App\Services\Boost;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\OrderHold;
use App\Models\Refund;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Boost\Contracts\BoostFunds;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Wallet\InsufficientWalletBalanceException;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Boost\BoostStates;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Wallet money for boosting. hold(): the buyer's full total moves to the restricted order-hold account.
 * settle(): the delivered part goes to platform revenue, the rest returns to the buyer. Both run inside one transaction
 * with the order, and both are idempotent.
 */
final class WalletBoostFunds implements BoostFunds
{
    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    public function isAvailable(): bool
    {
        return setting_bool('payments.wallet_enabled', false)
            && setting_bool('orders.protection_enabled', false)
            && setting('orders.protection_mechanism', 'none') === 'internal_restricted'
            && CurrencySetting::query()
                ->whereHas('currency', fn ($q) => $q->where('is_active', true))
                ->where('enabled_for_checkout', true)->where('enabled_for_refunds', true)->where('in_maintenance', false)
                ->exists();
    }

    public function available(User $user, string $currency): ?string
    {
        $account = $this->ledger->userAccount($user, WalletAccountType::UserAvailable, $currency);

        return $account === null ? '0.00000000' : MoneyMath::normalize($account->ledger_balance);
    }

    public function hold(Order $order, User $buyer): void
    {
        DB::transaction(function () use ($order, $buyer): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ((int) $locked->buyer_id !== (int) $buyer->getKey()) {
                throw new RuntimeException('This order does not belong to the buyer.');
            }

            if ($locked->status !== OrderStatus::PendingPayment || $locked->payment_state !== BoostStates::PAYMENT_UNPAID) {
                $posted = WalletTransaction::query()->where('idempotency_key', $this->key('hold', $locked))->where('status', 'posted')->exists();

                if ($locked->status === OrderStatus::Paid && $posted) {
                    return;
                }

                throw new RuntimeException('This order cannot be paid.');
            }

            $currency = strtoupper((string) $locked->currency_code);
            $setting = CurrencySetting::query()->where('currency_code', $currency)
                ->whereHas('currency', fn ($q) => $q->where('is_active', true))->lockForUpdate()->first();

            if ($setting === null || ! $setting->enabled_for_checkout || ! $setting->enabled_for_refunds || $setting->in_maintenance) {
                throw CheckoutException::currencyUnavailable();
            }

            $buyerAccount = $this->ledger->userAccount($buyer, WalletAccountType::UserAvailable, $currency);

            if ($buyerAccount === null) {
                throw BoostFundsException::insufficient();
            }

            $total = MoneyMath::normalize($locked->total);
            $holdAccount = $this->ledger->systemAccount(WalletAccountType::OrderHold, $currency);

            try {
                $tx = $this->ledger->post(
                    idempotencyKey: $this->key('hold', $locked),
                    kind: WalletEntryKind::Purchase,
                    currency: $currency,
                    gross: $total, fee: '0', net: $total,
                    user: $buyer, reference: $locked,
                    description: __('Social media boosting order :number', ['number' => $locked->order_number]),
                    lines: [
                        ['account_id' => (int) $buyerAccount->getKey(), 'debit' => $total, 'credit' => '0', 'memo' => __('Boosting order :number', ['number' => $locked->order_number])],
                        ['account_id' => (int) $holdAccount->getKey(), 'debit' => '0', 'credit' => $total, 'memo' => __('Held until delivery for order :number', ['number' => $locked->order_number])],
                    ],
                    metadata: ['order_uuid' => $locked->uuid, 'source' => 'boost'],
                );
            } catch (InsufficientWalletBalanceException $e) {
                if ($e->accountType === WalletAccountType::UserAvailable) {
                    throw BoostFundsException::insufficient();
                }

                throw $e;
            }

            $now = now();

            OrderHold::query()->create([
                'order_id' => $locked->getKey(), 'wallet_transaction_id' => $tx->getKey(), 'amount' => $total, 'currency_code' => $currency,
                'status' => HoldStatus::Held, 'mechanism' => 'internal_restricted', 'held_at' => $now, 'release_eligible_at' => null,
            ]);

            $locked->forceFill([
                'status' => OrderStatus::Paid, 'payment_state' => BoostStates::PAYMENT_PAID, 'protection_mode' => 'internal_restricted',
                'paid_at' => $now, 'row_version' => $locked->row_version + 1,
            ])->save();
        }, attempts: 3);
    }

    public function settle(Order $order, string $charge, string $refund, string $reason): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException('Boost settlement must run inside the order transaction.');
        }

        $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
        $hold = OrderHold::query()->where('order_id', $locked->getKey())->lockForUpdate()->first();

        if ($hold === null) {
            throw new RuntimeException('A paid boosting order is missing its hold record.');
        }

        if (in_array($hold->status, [HoldStatus::Released, HoldStatus::Refunded], true)) {
            return; // already settled
        }

        if ($hold->status !== HoldStatus::Held) {
            throw new RuntimeException('The hold on this order cannot be settled.');
        }

        $currency = strtoupper((string) $locked->currency_code);
        $total = MoneyMath::normalize($locked->total);
        $charge = MoneyMath::normalize($charge);
        $refund = MoneyMath::normalize($refund);

        if (MoneyMath::decimal($charge)->plus(MoneyMath::decimal($refund))->compareTo(MoneyMath::decimal($total)) !== 0
            || MoneyMath::decimal($total)->compareTo(MoneyMath::decimal(MoneyMath::normalize($hold->amount))) !== 0) {
            throw new RuntimeException('The settlement does not add up to the held amount.');
        }

        $buyer = User::query()->findOrFail($locked->buyer_id);
        $holdAccount = $this->ledger->systemAccount(WalletAccountType::OrderHold, $currency);
        $now = now();
        $saleTx = null;
        $refundTx = null;

        if (MoneyMath::decimal($charge)->isGreaterThan('0')) {
            $revenue = $this->ledger->systemAccount(WalletAccountType::PlatformFees, $currency);
            $saleTx = $this->ledger->post(
                idempotencyKey: $this->key('settle', $locked),
                kind: WalletEntryKind::Sale, currency: $currency, gross: $charge, fee: '0', net: $charge,
                user: $buyer, reference: $locked,
                description: __('Social media boosting delivered :number', ['number' => $locked->order_number]),
                lines: [
                    ['account_id' => (int) $holdAccount->getKey(), 'debit' => $charge, 'credit' => '0', 'memo' => __('Released for delivered boosting :number', ['number' => $locked->order_number])],
                    ['account_id' => (int) $revenue->getKey(), 'debit' => '0', 'credit' => $charge, 'memo' => __('Boosting revenue for order :number', ['number' => $locked->order_number])],
                ],
                metadata: ['order_uuid' => $locked->uuid, 'source' => 'boost', 'reason' => $reason],
            );
        }

        if (MoneyMath::decimal($refund)->isGreaterThan('0')) {
            $buyerAccount = $this->ledger->userAccount($buyer, WalletAccountType::UserAvailable, $currency, create: true);
            $refundRow = Refund::query()->forceCreate([
                'uuid' => (string) Str::uuid(), 'order_id' => $locked->getKey(), 'amount' => $refund, 'currency_code' => $currency,
                'reason' => mb_substr($reason, 0, 80), 'initiated_by_type' => 'system', 'initiated_by_id' => null,
                'status' => 'initiated', 'idempotency_key' => $this->key('refund', $locked),
            ]);
            $refundTx = $this->ledger->post(
                idempotencyKey: $this->key('refund', $locked),
                kind: WalletEntryKind::Refund, currency: $currency, gross: $refund, fee: '0', net: $refund,
                user: $buyer, reference: $refundRow,
                description: __('Social media boosting refund :number', ['number' => $locked->order_number]),
                lines: [
                    ['account_id' => (int) $holdAccount->getKey(), 'debit' => $refund, 'credit' => '0', 'memo' => __('Refunded undelivered boosting :number', ['number' => $locked->order_number])],
                    ['account_id' => (int) $buyerAccount->getKey(), 'debit' => '0', 'credit' => $refund, 'memo' => __('Boosting refund for order :number', ['number' => $locked->order_number])],
                ],
                metadata: ['order_uuid' => $locked->uuid, 'source' => 'boost', 'reason' => $reason],
            );
            $refundRow->forceFill(['status' => 'completed', 'wallet_transaction_id' => $refundTx->getKey(), 'completed_at' => $now])->save();
        }

        $hold->forceFill([
            'status' => $saleTx !== null ? HoldStatus::Released : HoldStatus::Refunded,
            'settlement_wallet_transaction_id' => $saleTx?->getKey(),
            'refund_wallet_transaction_id' => $refundTx?->getKey(),
            'release_eligible_at' => $hold->release_eligible_at ?? $now,
            'released_at' => $saleTx !== null ? $now : null,
            'refunded_at' => $refundTx !== null ? $now : null,
            'row_version' => $hold->row_version + 1,
        ])->save();
    }

    private function key(string $step, Order $order): string
    {
        return "boost-order-{$step}:{$order->uuid}";
    }
}