<?php

namespace App\Services\Marketplace\Checkout;

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\Order;
use App\Models\OrderHold;
use App\Models\OrderStateTransition;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\MarketplaceOrderCanceledByBuyer;
use App\Notifications\MarketplaceOrderDelivered;
use App\Notifications\MarketplaceOrderRefunded;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Marketplace\JsonColumn;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class OrderFundsLifecycleService
{
    public function __construct(private readonly WalletLedgerPostingService $ledger) {}

    public function markDeliveredBySeller(Order $order, User $seller, string $deliveryNote): Order
    {
        $deliveryNote = trim($deliveryNote);

        if ($deliveryNote === '') {
            throw CheckoutException::notDeliverable();
        }

        return DB::transaction(function () use ($order, $seller, $deliveryNote): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ((int) $lockedOrder->seller_id !== (int) $seller->getKey()) {
                throw new AuthorizationException;
            }

            $source = $lockedOrder->metadata['source'] ?? null;

            if (! in_array($source, [null, 'marketplace'], true)
                || $lockedOrder->payment_state !== OrderStateMap::PAYMENT_PAID
                || ! in_array($lockedOrder->status, [
                    OrderStatus::Paid,
                    OrderStatus::SellerAccepted,
                    OrderStatus::InProgress,
                ], true)) {
                throw CheckoutException::notDeliverable();
            }

            $hold = OrderHold::query()
                ->where('order_id', $lockedOrder->getKey())
                ->lockForUpdate()
                ->first();

            $sellerNet = MoneyMath::normalize($lockedOrder->seller_net);
            $hasSellerProceeds = MoneyMath::decimal($sellerNet)->compareTo(0) > 0;
            $validHoldStatus = $hold !== null && ($hasSellerProceeds
                ? in_array($hold->status, [HoldStatus::Held, HoldStatus::ReleaseEligible], true)
                : $hold->status === HoldStatus::NotHeld);

            if (! $validHoldStatus) {
                throw CheckoutException::notDeliverable();
            }

            if ($hasSellerProceeds
                && MoneyMath::decimal($hold->amount)->compareTo(MoneyMath::decimal($sellerNet)) !== 0) {
                throw new RuntimeException('Marketplace order hold does not match seller proceeds.');
            }

            $now = now();
            $delivery = $lockedOrder->deliveries()->create([
                'seller_id' => $seller->getKey(),
                'delivery_note' => $deliveryNote,
                'visibility' => 'buyer_only',
                'metadata' => ['source' => 'seller_order_desk'],
                'delivered_at' => $now,
            ]);

            $lockedOrder->items()->update(['status' => OrderStateMap::ITEM_DELIVERED]);

            $from = $lockedOrder->status->value;
            $lockedOrder->forceFill([
                'status' => OrderStatus::AwaitingBuyerConfirmation,
                'fulfillment_state' => OrderStateMap::FULFILLMENT_AWAITING_BUYER_CONFIRMATION,
                'delivered_at' => $now,
                'row_version' => $lockedOrder->row_version + 1,
            ])->save();

            OrderStateTransition::query()->create([
                'order_id' => $lockedOrder->getKey(),
                'from_state' => $from,
                'to_state' => OrderStatus::AwaitingBuyerConfirmation->value,
                'actor_type' => 'seller',
                'actor_id' => $seller->getKey(),
                'reason_code' => 'seller_marked_order_delivered',
                'metadata' => ['order_delivery_id' => $delivery->getKey()],
            ]);

            User::query()->findOrFail($lockedOrder->buyer_id)->notify(new MarketplaceOrderDelivered(
                orderUuid: $lockedOrder->uuid,
                orderNumber: $lockedOrder->order_number,
                sellerName: $seller->name,
            ));

            return $lockedOrder;
        }, attempts: 3);
    }

    public function complete(Order $order, User $buyer): Order
    {
        return $this->completeAs($order, $buyer, 'buyer', 'buyer_confirmed_completion');
    }

    public function completeAutomatically(Order $order, string $reason): Order
    {
        if (preg_match('/^[a-z0-9_]{3,80}$/', $reason) !== 1) {
            throw new RuntimeException('System completion reason is invalid.');
        }

        return $this->completeAs($order, null, 'system', $reason);
    }

    private function completeAs(Order $order, ?User $initiator, string $actorType, string $reason): Order
    {
        return DB::transaction(function () use ($order, $initiator, $actorType, $reason): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($initiator !== null) {
                $this->authorizeBuyer($lockedOrder, $initiator);
            } elseif ($lockedOrder->status !== OrderStatus::Delivered
                || ! in_array($lockedOrder->metadata['source'] ?? null, ['gift_card', 'number_activation', 'proxy', 'bill_payment'], true)) {
                throw CheckoutException::notCompletable();
            }

            if ($lockedOrder->status === OrderStatus::Completed) {
                return $lockedOrder;
            }

            if (! in_array($lockedOrder->status, [OrderStatus::Delivered, OrderStatus::AwaitingBuyerConfirmation], true)) {
                throw CheckoutException::notCompletable();
            }

            $hold = OrderHold::query()->where('order_id', $lockedOrder->getKey())->lockForUpdate()->first();

            if ($hold === null) {
                throw new RuntimeException('A paid marketplace order is missing its wallet hold record.');
            }

            $settlement = null;
            $sellerNet = MoneyMath::normalize($lockedOrder->seller_net);

            if (MoneyMath::decimal($sellerNet)->compareTo(0) > 0) {
                if (! in_array($hold->status, [HoldStatus::Held, HoldStatus::ReleaseEligible], true)
                    || MoneyMath::decimal($hold->amount)->compareTo(MoneyMath::decimal($sellerNet)) !== 0) {
                    throw CheckoutException::notCompletable();
                }

                $holdAccount = $this->ledger->systemAccount(WalletAccountType::OrderHold, $lockedOrder->currency_code);

                if ($lockedOrder->seller_id === null) {
                    if (! in_array($lockedOrder->metadata['source'] ?? null, ['website', 'website_custom_quotation', 'number_activation', 'proxy', 'bill_payment'], true)) {
                        throw CheckoutException::notCompletable();
                    }

                    $platformAccount = $this->ledger->systemAccount(WalletAccountType::PlatformFees, $lockedOrder->currency_code);
                    $buyer = User::query()->findOrFail($lockedOrder->buyer_id);
                    $serviceName = match ($lockedOrder->metadata['source'] ?? null) {
                        'proxy' => __('proxy service'),
                        'bill_payment' => __('bill payment'),
                        default => __('website service'),
                    };

                    $settlement = $this->ledger->post(
                        idempotencyKey: 'marketplace-order-settlement:'.$lockedOrder->uuid,
                        kind: WalletEntryKind::Sale,
                        currency: $lockedOrder->currency_code,
                        gross: $sellerNet,
                        fee: '0',
                        net: $sellerNet,
                        user: $buyer,
                        reference: $lockedOrder,
                        description: __('Greenland :service fulfillment :number', [
                            'service' => $serviceName,
                            'number' => $lockedOrder->order_number,
                        ]),
                        lines: [
                            [
                                'account_id' => (int) $holdAccount->getKey(),
                                'debit' => $sellerNet,
                                'credit' => '0',
                                'memo' => __('Released :service funds for order :number', [
                                    'service' => $serviceName,
                                    'number' => $lockedOrder->order_number,
                                ]),
                            ],
                            [
                                'account_id' => (int) $platformAccount->getKey(),
                                'debit' => '0',
                                'credit' => $sellerNet,
                                'memo' => __('Greenland :service revenue for order :number', [
                                    'service' => $serviceName,
                                    'number' => $lockedOrder->order_number,
                                ]),
                            ],
                        ],
                        metadata: ['order_uuid' => $lockedOrder->uuid, 'source' => $lockedOrder->metadata['source']],
                    );
                } else {
                    $seller = User::query()->find($lockedOrder->seller_id);

                    if ($seller === null) {
                        throw new RuntimeException('The marketplace seller for a held order no longer exists.');
                    }

                    $sellerAccount = $this->ledger->userAccount(
                        $seller,
                        WalletAccountType::UserAvailable,
                        $lockedOrder->currency_code,
                        create: true,
                    );

                    $settlement = $this->ledger->post(
                        idempotencyKey: 'marketplace-order-settlement:'.$lockedOrder->uuid,
                        kind: WalletEntryKind::Sale,
                        currency: $lockedOrder->currency_code,
                        gross: $sellerNet,
                        fee: '0',
                        net: $sellerNet,
                        user: $seller,
                        reference: $lockedOrder,
                        description: __('Marketplace sale :number', ['number' => $lockedOrder->order_number]),
                        lines: [
                            [
                                'account_id' => (int) $holdAccount->getKey(),
                                'debit' => $sellerNet,
                                'credit' => '0',
                                'memo' => __('Released proceeds for order :number', ['number' => $lockedOrder->order_number]),
                            ],
                            [
                                'account_id' => (int) $sellerAccount->getKey(),
                                'debit' => '0',
                                'credit' => $sellerNet,
                                'memo' => __('Seller earnings for order :number', ['number' => $lockedOrder->order_number]),
                            ],
                        ],
                        metadata: ['order_uuid' => $lockedOrder->uuid],
                    );
                }

                $hold->forceFill([
                    'status' => HoldStatus::Released,
                    'settlement_wallet_transaction_id' => $settlement->getKey(),
                    'release_eligible_at' => $hold->release_eligible_at ?? now(),
                    'released_at' => now(),
                    'row_version' => $hold->row_version + 1,
                ])->save();
            } elseif ($hold->status !== HoldStatus::NotHeld) {
                throw CheckoutException::notCompletable();
            }

            $from = $lockedOrder->status->value;
            $now = now();
            $lockedOrder->forceFill([
                'status' => OrderStatus::Completed,
                'fulfillment_state' => OrderStateMap::FULFILLMENT_COMPLETED,
                'buyer_confirmed_at' => $lockedOrder->buyer_confirmed_at ?? $now,
                'completed_at' => $now,
                'row_version' => $lockedOrder->row_version + 1,
            ])->save();

            OrderStateTransition::query()->create([
                'order_id' => $lockedOrder->getKey(),
                'from_state' => $from,
                'to_state' => OrderStatus::Completed->value,
                'actor_type' => $actorType,
                'actor_id' => $initiator?->getKey(),
                'reason_code' => $reason,
                'metadata' => $settlement !== null ? ['wallet_transaction_id' => $settlement->getKey()] : null,
            ]);

            return $lockedOrder;
        }, attempts: 3);
    }

    public function refundBeforeFulfillment(Order $order, User $buyer): Order
    {
        return $this->refundBeforeFulfillmentAs($order, $buyer, 'buyer', 'buyer_canceled_before_fulfillment');
    }

    public function refundBeforeFulfillmentBySystem(Order $order, string $reason): Order
    {
        if (preg_match('/^[a-z0-9_]{3,80}$/', $reason) !== 1) {
            throw new RuntimeException('System refund reason is invalid.');
        }

        return $this->refundBeforeFulfillmentAs($order, null, 'system', $reason);
    }

    public function refundBeforeFulfillmentBySeller(Order $order, User $seller, string $reason): Order
    {
        return $this->refundBeforeFulfillmentAs($order, $seller, 'seller', $reason);
    }

    private function refundBeforeFulfillmentAs(Order $order, ?User $initiator, string $actorType, string $reason): Order
    {
        return DB::transaction(function () use ($order, $initiator, $actorType, $reason): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            $buyer = User::query()->findOrFail($lockedOrder->buyer_id);

            if ($initiator !== null && (int) $lockedOrder->buyer_id !== (int) $initiator->getKey()) {
                if ($actorType !== 'seller'
                    || ($lockedOrder->metadata['source'] ?? null) !== 'gift_card'
                    || (int) $lockedOrder->seller_id !== (int) $initiator->getKey()) {
                    throw new AuthorizationException;
                }
            }

            if ($lockedOrder->status === OrderStatus::Refunded) {
                return $lockedOrder;
            }

            if ($lockedOrder->status !== OrderStatus::Paid || $lockedOrder->payment_state !== OrderStateMap::PAYMENT_PAID) {
                throw CheckoutException::notRefundable();
            }

            $hold = OrderHold::query()->where('order_id', $lockedOrder->getKey())->lockForUpdate()->first();

            if ($hold === null || ! in_array($hold->status, [HoldStatus::Held, HoldStatus::NotHeld], true)) {
                throw CheckoutException::notRefundable();
            }

            $currency = $lockedOrder->currency_code;
            $total = MoneyMath::normalize($lockedOrder->total);
            $sellerNet = MoneyMath::normalize($lockedOrder->seller_net);
            $heldAmount = MoneyMath::normalize($hold->amount);

            if (MoneyMath::decimal($heldAmount)->compareTo(MoneyMath::decimal($sellerNet)) !== 0) {
                throw new RuntimeException('Marketplace order hold does not match seller proceeds.');
            }

            $buyerAccount = $this->ledger->userAccount($buyer, WalletAccountType::UserAvailable, $currency);

            if ($buyerAccount === null) {
                throw new RuntimeException('The buyer wallet account for a paid order no longer exists.');
            }

            $feeAmount = (string) MoneyMath::decimal($total)->minus(MoneyMath::decimal($sellerNet));
            $feesAccount = $this->ledger->systemAccount(WalletAccountType::PlatformFees, $currency);
            $holdAccount = MoneyMath::decimal($sellerNet)->compareTo(0) > 0
                ? $this->ledger->systemAccount(WalletAccountType::OrderHold, $currency)
                : null;
            $idempotencyKey = 'marketplace-order-refund:'.$lockedOrder->uuid;
            $refund = Refund::query()->forceCreate([
                'uuid' => (string) Str::uuid(),
                'order_id' => $lockedOrder->getKey(),
                'amount' => $total,
                'currency_code' => $currency,
                'reason' => $reason,
                'initiated_by_type' => $actorType,
                'initiated_by_id' => $initiator?->getKey(),
                'status' => 'initiated',
                'idempotency_key' => $idempotencyKey,
            ]);
            $lines = [];

            if (MoneyMath::decimal($feeAmount)->compareTo(0) > 0) {
                $lines[] = [
                    'account_id' => (int) $feesAccount->getKey(),
                    'debit' => $feeAmount,
                    'credit' => '0',
                    'memo' => __('Refunded marketplace fees for order :number', ['number' => $lockedOrder->order_number]),
                ];
            }

            if ($holdAccount !== null) {
                $lines[] = [
                    'account_id' => (int) $holdAccount->getKey(),
                    'debit' => $sellerNet,
                    'credit' => '0',
                    'memo' => __('Refunded restricted proceeds for order :number', ['number' => $lockedOrder->order_number]),
                ];
            }

            $lines[] = [
                'account_id' => (int) $buyerAccount->getKey(),
                'debit' => '0',
                'credit' => $total,
                'memo' => __('Marketplace order refund :number', ['number' => $lockedOrder->order_number]),
            ];

            $transaction = $this->ledger->post(
                idempotencyKey: $idempotencyKey,
                kind: WalletEntryKind::Refund,
                currency: $currency,
                gross: $total,
                fee: '0',
                net: $total,
                user: $buyer,
                reference: $refund,
                description: __('Marketplace order refund :number', ['number' => $lockedOrder->order_number]),
                lines: $lines,
                metadata: ['order_uuid' => $lockedOrder->uuid],
                reversesTransactionId: (int) $hold->wallet_transaction_id,
            );

            $now = now();
            $refund->forceFill([
                'status' => 'completed',
                'wallet_transaction_id' => $transaction->getKey(),
                'completed_at' => $now,
            ])->save();

            $hold->forceFill([
                'status' => HoldStatus::Refunded,
                'refund_wallet_transaction_id' => $transaction->getKey(),
                'refunded_at' => $now,
                'row_version' => $hold->row_version + 1,
            ])->save();

            $from = $lockedOrder->status->value;
            $lockedOrder->forceFill([
                'status' => OrderStatus::Refunded,
                'payment_state' => OrderStateMap::PAYMENT_REFUNDED,
                'fulfillment_state' => OrderStateMap::FULFILLMENT_CANCELED,
                'refunded_at' => $now,
                'cancel_reason' => $reason,
                'row_version' => $lockedOrder->row_version + 1,
            ])->save();

            $this->restoreReservedStock($lockedOrder);

            OrderStateTransition::query()->create([
                'order_id' => $lockedOrder->getKey(),
                'from_state' => $from,
                'to_state' => OrderStatus::Refunded->value,
                'actor_type' => $actorType,
                'actor_id' => $initiator?->getKey(),
                'reason_code' => $reason,
                'metadata' => ['refund_id' => $refund->getKey(), 'wallet_transaction_id' => $transaction->getKey()],
            ]);

            $source = $lockedOrder->metadata['source'] ?? null;
            $isP2pOrder = $source === 'p2p';
            $isGiftCardOrder = $source === 'gift_card';

            if (! $isP2pOrder && ! $isGiftCardOrder) {
                $buyer->notify(new MarketplaceOrderRefunded(
                    orderUuid: $lockedOrder->uuid,
                    orderNumber: $lockedOrder->order_number,
                    amount: $total,
                    currency: $currency,
                ));
            }

            if (! $isP2pOrder && ! $isGiftCardOrder && $actorType === 'buyer' && $lockedOrder->seller_id !== null) {
                User::withTrashed()->findOrFail($lockedOrder->seller_id)->notify(new MarketplaceOrderCanceledByBuyer(
                    orderUuid: $lockedOrder->uuid,
                    orderNumber: $lockedOrder->order_number,
                ));
            }

            return $lockedOrder;
        }, attempts: 3);
    }

    private function authorizeBuyer(Order $order, User $buyer): void
    {
        if ((int) $order->buyer_id !== (int) $buyer->getKey()) {
            throw new AuthorizationException;
        }
    }

    private function restoreReservedStock(Order $order): void
    {
        $metadata = JsonColumn::decode($order->metadata);

        if (($metadata['stock_restored'] ?? false) === true) {
            return;
        }

        $reserved = $metadata['stock_reserved'] ?? null;

        if (is_array($reserved)) {
            $table = $reserved['table'] ?? null;
            $id = (int) ($reserved['id'] ?? 0);
            $quantity = (int) ($reserved['quantity'] ?? 0);

            if (! in_array($table, ['products', 'product_variants', 'gifts', 'proxy_products'], true) || $id < 1 || $quantity < 1) {
                throw new RuntimeException('Marketplace order stock reservation metadata is invalid.');
            }

            $stockColumn = $table === 'proxy_products' ? 'stock_count' : 'stock_quantity';
            $restored = DB::table($table)->where('id', $id)->increment($stockColumn, $quantity);

            if ($restored !== 1) {
                throw new RuntimeException('Marketplace order stock reservation could not be restored.');
            }
        }

        $metadata['stock_restored'] = true;
        $order->forceFill(['metadata' => $metadata])->save();
    }
}
