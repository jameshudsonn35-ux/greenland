<?php

namespace App\Services\Marketplace\Checkout;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\OrderHold;
use App\Models\OrderStateTransition;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\MarketplaceOrderPlaced;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Wallet\InsufficientWalletBalanceException;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class WalletOrderPaymentHandler implements OrderPaymentHandler
{
    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    public function isAvailable(): bool
    {
        return setting_bool('payments.wallet_enabled', false)
            && setting_bool('orders.protection_enabled', false)
            && setting('orders.protection_mechanism', 'none') === 'internal_restricted'
            && CurrencySetting::query()
                ->whereHas('currency', fn ($query) => $query->where('is_active', true))
                ->where('enabled_for_checkout', true)
                ->where('enabled_for_refunds', true)
                ->where('in_maintenance', false)
                ->exists();
    }

    public function collect(Order $order, User $buyer): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException('Wallet order payments must run inside the order transaction.');
        }

        $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());

        if ((int) $lockedOrder->buyer_id !== (int) $buyer->getKey()) {
            throw CheckoutException::notPayable();
        }

        if ($lockedOrder->status !== OrderStatus::PendingPayment || $lockedOrder->payment_state !== OrderStateMap::PAYMENT_UNPAID) {
            $existing = WalletTransaction::query()
                ->where('idempotency_key', $this->paymentKey($lockedOrder))
                ->where('status', 'posted')
                ->first();

            if ($lockedOrder->status === OrderStatus::Paid && $existing !== null) {
                return;
            }

            throw CheckoutException::notPayable();
        }

        $currency = strtoupper((string) $lockedOrder->currency_code);
        $currencySetting = CurrencySetting::query()
            ->where('currency_code', $currency)
            ->whereHas('currency', fn ($query) => $query->where('is_active', true))
            ->lockForUpdate()
            ->first();

        if ($currencySetting === null
            || ! $currencySetting->enabled_for_checkout
            || ! $currencySetting->enabled_for_refunds
            || $currencySetting->in_maintenance
            || ($lockedOrder->seller_id !== null && ! $currencySetting->enabled_for_seller_earnings)) {
            throw CheckoutException::currencyUnavailable();
        }

        $buyerAccount = $this->ledger->userAccount($buyer, WalletAccountType::UserAvailable, $currency);

        if ($buyerAccount === null) {
            throw CheckoutException::insufficientFunds();
        }

        $total = MoneyMath::normalize($lockedOrder->total);
        $sellerNet = MoneyMath::normalize($lockedOrder->seller_net);
        $fees = (string) MoneyMath::decimal($total)->minus(MoneyMath::decimal($sellerNet));

        if (MoneyMath::decimal($sellerNet)->isGreaterThan($total) || MoneyMath::decimal($fees)->isNegative()) {
            throw new RuntimeException('Marketplace order totals do not reconcile.');
        }

        $feesAccount = $this->ledger->systemAccount(WalletAccountType::PlatformFees, $currency);
        $holdAccount = MoneyMath::decimal($sellerNet)->compareTo(0) > 0
            ? $this->ledger->systemAccount(WalletAccountType::OrderHold, $currency)
            : null;
        $lines = [[
            'account_id' => (int) $buyerAccount->getKey(),
            'debit' => $total,
            'credit' => '0',
            'memo' => __('Marketplace order :number', ['number' => $lockedOrder->order_number]),
        ]];

        if (MoneyMath::decimal($fees)->compareTo(0) > 0) {
            $lines[] = [
                'account_id' => (int) $feesAccount->getKey(),
                'debit' => '0',
                'credit' => $fees,
                'memo' => __('Marketplace fees for order :number', ['number' => $lockedOrder->order_number]),
            ];
        }

        if ($holdAccount !== null) {
            $lines[] = [
                'account_id' => (int) $holdAccount->getKey(),
                'debit' => '0',
                'credit' => $sellerNet,
                'memo' => __('Restricted seller proceeds for order :number', ['number' => $lockedOrder->order_number]),
            ];
        }

        try {
            $transaction = $this->ledger->post(
                idempotencyKey: $this->paymentKey($lockedOrder),
                kind: WalletEntryKind::Purchase,
                currency: $currency,
                gross: $total,
                fee: $fees,
                net: $sellerNet,
                user: $buyer,
                reference: $lockedOrder,
                description: __('Marketplace purchase :number', ['number' => $lockedOrder->order_number]),
                lines: $lines,
                metadata: ['order_uuid' => $lockedOrder->uuid],
            );
        } catch (InsufficientWalletBalanceException $exception) {
            if ($exception->accountType === WalletAccountType::UserAvailable) {
                throw CheckoutException::insufficientFunds();
            }

            throw $exception;
        }

        $now = now();
        OrderHold::query()->create([
            'order_id' => $lockedOrder->getKey(),
            'wallet_transaction_id' => $transaction->getKey(),
            'amount' => $sellerNet,
            'currency_code' => $currency,
            'status' => $holdAccount !== null ? HoldStatus::Held : HoldStatus::NotHeld,
            'mechanism' => $holdAccount !== null ? 'internal_restricted' : null,
            'held_at' => $holdAccount !== null ? $now : null,
            'release_eligible_at' => null,
        ]);

        $lockedOrder->forceFill([
            'status' => OrderStatus::Paid,
            'payment_state' => OrderStateMap::PAYMENT_PAID,
            'protection_mode' => 'internal_restricted',
            'paid_at' => $now,
            'row_version' => $lockedOrder->row_version + 1,
        ])->save();

        OrderStateTransition::query()->create([
            'order_id' => $lockedOrder->getKey(),
            'from_state' => OrderStatus::PendingPayment->value,
            'to_state' => OrderStatus::Paid->value,
            'actor_type' => 'buyer',
            'actor_id' => $buyer->getKey(),
            'reason_code' => 'wallet_payment',
            'metadata' => ['wallet_transaction_id' => $transaction->getKey()],
        ]);

        $source = $lockedOrder->metadata['source'] ?? null;

        if ($lockedOrder->seller_id !== null && ! in_array($source, ['p2p', 'gift_card'], true)) {
            $seller = User::query()->findOrFail($lockedOrder->seller_id);
            $listingTitle = (string) $lockedOrder->items()->value('title_snapshot');

            $seller->notify(new MarketplaceOrderPlaced(
                orderUuid: $lockedOrder->uuid,
                orderNumber: $lockedOrder->order_number,
                listingTitle: $listingTitle,
            ));
        }
    }

    private function paymentKey(Order $order): string
    {
        return 'marketplace-order-payment:'.$order->uuid;
    }
}
