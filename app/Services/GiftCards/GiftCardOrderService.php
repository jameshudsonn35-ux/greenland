<?php

namespace App\Services\GiftCards;

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardOfferType;
use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Enums\OrderStatus;
use App\Exceptions\GiftCardTradeException;
use App\Models\GiftCardOffer;
use App\Models\GiftCardOrder;
use App\Models\KycVerification;
use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\OrderItem;
use App\Models\OrderStateTransition;
use App\Models\User;
use App\Notifications\GiftCardOrderNotification;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class GiftCardOrderService
{
    public function __construct(
        private readonly OrderPaymentHandler $payments,
        private readonly OrderFundsLifecycleService $funds,
    ) {}

    /**
     * @return array{card_amount: string, subtotal: string, fee: string, total: string, seller_fee: string, seller_net: string, fee_percent: string}|null
     */
    public function quote(GiftCardOffer $offer, string $amount): ?array
    {
        try {
            $calculation = $this->calculate($offer, $amount);
        } catch (GiftCardTradeException|InvalidArgumentException) {
            return null;
        }

        return [
            'card_amount' => (string) $calculation['card_amount'],
            'subtotal' => (string) $calculation['subtotal'],
            'fee' => (string) $calculation['fee'],
            'total' => (string) $calculation['total'],
            'seller_fee' => (string) $calculation['seller_fee'],
            'seller_net' => (string) $calculation['seller_net'],
            'fee_percent' => (string) $calculation['fee_percent'],
        ];
    }

    public function purchase(
        User $buyer,
        string $publicId,
        string $amount,
        string $idempotencyKey,
        ?string $ipAddress,
    ): GiftCardOrder {
        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $idempotencyKey) !== 1) {
            throw GiftCardTradeException::invalidState();
        }

        try {
            $enteredAmount = MoneyMath::decimal($amount);
        } catch (InvalidArgumentException) {
            throw GiftCardTradeException::invalidAmount();
        }

        try {
            return DB::transaction(function () use ($buyer, $publicId, $enteredAmount, $idempotencyKey, $ipAddress): GiftCardOrder {
                $existing = GiftCardOrder::query()
                    ->with('orderItem.order')
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();
                $requestHash = $this->requestHash($publicId, (string) $enteredAmount);

                if ($existing !== null) {
                    if ((int) $existing->orderItem?->order?->buyer_id !== (int) $buyer->getKey()
                        || ($existing->meta['request_hash'] ?? null) !== $requestHash) {
                        throw GiftCardTradeException::idempotencyConflict();
                    }

                    return $existing;
                }

                if (! $this->payments->isAvailable() || ! setting_bool('payments.checkout_enabled', false)) {
                    throw GiftCardTradeException::paymentUnavailable();
                }

                if (setting_bool('auth.email_verification_required', true) && ! $buyer->hasVerifiedEmail()) {
                    throw GiftCardTradeException::emailVerificationRequired();
                }

                $offer = GiftCardOffer::query()
                    ->with(['brand', 'seller'])
                    ->where('public_id', $publicId)
                    ->where('type', GiftCardOfferType::Sell)
                    ->where('status', GiftCardOfferStatus::Active)
                    ->lockForUpdate()
                    ->first();

                if ($offer === null || ! $offer->brand?->is_active || ! $offer->seller) {
                    throw GiftCardTradeException::unavailable();
                }

                if ((int) $offer->user_id === (int) $buyer->getKey()) {
                    throw GiftCardTradeException::ownOffer();
                }

                if ($offer->requires_verified_counterparty && ! $this->isIdentityVerified($buyer)) {
                    throw GiftCardTradeException::verifiedBuyerRequired();
                }

                $calculation = $this->calculate($offer, (string) $enteredAmount);
                $this->reserveAmount($offer, $calculation['card_amount']);
                $order = $this->createMarketplaceOrder(
                    buyer: $buyer,
                    offer: $offer,
                    calculation: $calculation,
                    idempotencyKey: $idempotencyKey,
                    ipAddress: $ipAddress,
                );
                $item = $this->createOrderItem($order, $offer, $calculation);
                $giftCardOrder = GiftCardOrder::query()->create([
                    'order_item_id' => $item->getKey(),
                    'gift_card_offer_id' => $offer->getKey(),
                    'brand_name' => $offer->brand->name,
                    'card_type' => $offer->card_type,
                    'card_currency' => $offer->card_currency,
                    'card_region' => $offer->card_region,
                    'card_amount' => (string) $calculation['card_amount'],
                    'rate' => $offer->rate,
                    'pay_currency' => $offer->pay_currency,
                    'fee_amount' => (string) $calculation['fee'],
                    'funded_at' => now(),
                    'idempotency_key' => $idempotencyKey,
                    'meta' => [
                        'request_hash' => $requestHash,
                        'terms' => $offer->terms,
                    ],
                ]);

                try {
                    $this->payments->collect($order, $buyer);
                } catch (CheckoutException $exception) {
                    throw GiftCardTradeException::checkoutFailed($exception->getMessage());
                }

                $offer->seller->notify(new GiftCardOrderNotification(
                    orderUuid: $order->uuid,
                    title: __('New gift-card order'),
                    body: __('A buyer placed order :number for :brand. Open it to review the order and delivery details.', [
                        'number' => $order->order_number,
                        'brand' => $offer->brand->name,
                    ]),
                ));

                return $giftCardOrder->refresh();
            }, attempts: 3);
        } catch (QueryException $exception) {
            $existing = GiftCardOrder::query()
                ->with('orderItem.order')
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing === null) {
                throw $exception;
            }

            if ((int) $existing->orderItem?->order?->buyer_id !== (int) $buyer->getKey()
                || ($existing->meta['request_hash'] ?? null) !== $this->requestHash($publicId, (string) $enteredAmount)) {
                throw GiftCardTradeException::idempotencyConflict();
            }

            return $existing;
        }
    }

    /**
     * @param  array{code?: ?string, pin?: ?string, serial?: ?string, instructions?: ?string}  $details
     */
    public function deliver(User $seller, string $orderUuid, array $details): Order
    {
        return DB::transaction(function () use ($seller, $orderUuid, $details): Order {
            [$order, $giftCardOrder] = $this->lockGiftCardOrder($orderUuid);

            if ((int) $order->seller_id !== (int) $seller->getKey()) {
                abort(404);
            }

            $deliveryDetails = array_filter([
                'code' => filled($details['code'] ?? null) ? trim((string) $details['code']) : null,
                'pin' => filled($details['pin'] ?? null) ? trim((string) $details['pin']) : null,
                'serial' => filled($details['serial'] ?? null) ? trim((string) $details['serial']) : null,
                'instructions' => filled($details['instructions'] ?? null) ? trim((string) $details['instructions']) : null,
            ], fn (?string $value): bool => $value !== null);

            if ($order->status !== OrderStatus::Paid || $deliveryDetails === []) {
                throw GiftCardTradeException::deliveryRequired();
            }

            if ($order->deliveries()->exists()) {
                throw GiftCardTradeException::invalidState();
            }

            $now = now();
            $item = $order->items()->firstOrFail();
            OrderDelivery::query()->create([
                'order_id' => $order->getKey(),
                'order_item_id' => $item->getKey(),
                'seller_id' => $seller->getKey(),
                'content_ciphertext' => json_encode($deliveryDetails, JSON_THROW_ON_ERROR),
                'delivery_note' => __('Gift-card details delivered securely.'),
                'visibility' => 'buyer_only',
                'delivered_at' => $now,
                'retention_until' => $now->copy()->addDays(90),
            ]);

            $order->forceFill([
                'status' => OrderStatus::Delivered,
                'fulfillment_state' => 'delivered',
                'delivered_at' => $now,
                'row_version' => $order->row_version + 1,
            ])->save();
            $item->forceFill(['status' => 'delivered'])->save();
            $giftCardOrder->forceFill([
                'delivered_at' => $now,
                'auto_release_at' => $now->copy()->addHours($this->autoReleaseHours()),
            ])->save();
            $this->recordTransition($order, OrderStatus::Paid, OrderStatus::Delivered, 'seller', $seller, 'gift_card_delivered');

            User::query()->findOrFail($order->buyer_id)->notify(new GiftCardOrderNotification(
                orderUuid: $order->uuid,
                title: __('Gift card delivered'),
                body: __('The seller delivered your gift card. Reveal the details when you are ready to check them.'),
            ));

            return $order->refresh();
        }, attempts: 3);
    }

    public function reveal(User $buyer, string $orderUuid): OrderDelivery
    {
        return DB::transaction(function () use ($buyer, $orderUuid): OrderDelivery {
            [$order] = $this->lockGiftCardOrder($orderUuid);

            if ((int) $order->buyer_id !== (int) $buyer->getKey()) {
                abort(404);
            }

            if (! in_array($order->status, [OrderStatus::Delivered, OrderStatus::AwaitingBuyerConfirmation], true)) {
                throw GiftCardTradeException::invalidState();
            }

            $delivery = $order->deliveries()->lockForUpdate()->first();

            if ($delivery === null || blank($delivery->content_ciphertext)) {
                throw GiftCardTradeException::invalidState();
            }

            if ($delivery->first_revealed_at === null) {
                $delivery->forceFill(['first_revealed_at' => now()])->save();
            }

            return $delivery->refresh();
        }, attempts: 3);
    }

    public function confirmReceipt(User $buyer, string $orderUuid): Order
    {
        return $this->complete($orderUuid, $buyer, automatic: false);
    }

    public function cancel(User $participant, string $orderUuid, string $reason): Order
    {
        return DB::transaction(function () use ($participant, $orderUuid, $reason): Order {
            [$order, $giftCardOrder] = $this->lockGiftCardOrder($orderUuid);
            $isBuyer = (int) $order->buyer_id === (int) $participant->getKey();
            $isSeller = (int) $order->seller_id === (int) $participant->getKey();

            if (! $isBuyer && ! $isSeller) {
                abort(404);
            }

            if ($order->status !== OrderStatus::Paid || $order->deliveries()->exists()) {
                throw GiftCardTradeException::invalidState();
            }

            if ($isBuyer) {
                try {
                    $this->funds->refundBeforeFulfillment($order, $participant);
                } catch (CheckoutException $exception) {
                    throw GiftCardTradeException::checkoutFailed($exception->getMessage());
                }
            } else {
                try {
                    $this->funds->refundBeforeFulfillmentBySeller($order, $participant, 'gift_card_seller_cancelled');
                } catch (CheckoutException $exception) {
                    throw GiftCardTradeException::checkoutFailed($exception->getMessage());
                }
            }

            $this->releaseReservedAmount($giftCardOrder);
            $giftCardOrder->forceFill([
                'cancelled_at' => now(),
                'cancel_reason' => trim($reason),
            ])->save();

            $otherPartyId = $isBuyer ? $order->seller_id : $order->buyer_id;
            User::withTrashed()->findOrFail($otherPartyId)->notify(new GiftCardOrderNotification(
                orderUuid: $order->uuid,
                title: $isBuyer ? __('Buyer cancelled gift-card order') : __('Gift-card order cancelled'),
                body: $isBuyer
                    ? __('The buyer cancelled order :number for :brand before delivery. The payment was refunded.', [
                        'number' => $order->order_number,
                        'brand' => $giftCardOrder->brand_name,
                    ])
                    : __('The seller cancelled order :number for :brand before delivery. Your payment was refunded to your wallet.', [
                        'number' => $order->order_number,
                        'brand' => $giftCardOrder->brand_name,
                    ]),
            ));

            $participant->notify(new GiftCardOrderNotification(
                orderUuid: $order->uuid,
                title: __('Gift-card order cancelled'),
                body: $isBuyer
                    ? __('You cancelled order :number. The payment was refunded to your wallet.', ['number' => $order->order_number])
                    : __('You cancelled order :number. The buyer has been refunded.', ['number' => $order->order_number]),
            ));

            return $order->refresh();
        }, attempts: 3);
    }

    public function releaseDueOrders(): int
    {
        $released = 0;

        GiftCardOrder::query()
            ->awaitingRelease()
            ->where('auto_release_at', '<=', now())
            ->with('orderItem.order')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'order_item_id'])
            ->each(function (GiftCardOrder $giftCardOrder) use (&$released): void {
                $order = $giftCardOrder->orderItem?->order;

                if ($order === null || $order->status !== OrderStatus::Delivered) {
                    return;
                }

                $this->complete($order->uuid, null, automatic: true);
                $released++;
            });

        return $released;
    }

    /**
     * @param  array{card_amount: BigDecimal, subtotal: BigDecimal, fee: BigDecimal, total: BigDecimal, seller_fee: BigDecimal, seller_net: BigDecimal, fee_percent: BigDecimal}  $calculation
     */
    private function createMarketplaceOrder(
        User $buyer,
        GiftCardOffer $offer,
        array $calculation,
        string $idempotencyKey,
        ?string $ipAddress,
    ): Order {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';
        $number = $this->orderNumber($prefix);
        $order = new Order;
        $order->forceFill([
            'uuid' => (string) Str::uuid(),
            'order_number' => $number,
            'buyer_id' => $buyer->getKey(),
            'seller_id' => $offer->user_id,
            'status' => OrderStateMap::PENDING_PAYMENT,
            'payment_state' => OrderStateMap::PAYMENT_UNPAID,
            'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'internal_restricted',
            'currency_code' => $offer->pay_currency,
            'subtotal' => (string) $calculation['subtotal'],
            'discount_amount' => '0',
            'fee_total' => (string) $calculation['fee'],
            'tax_total' => '0',
            'total' => (string) $calculation['total'],
            'seller_gross' => (string) $calculation['subtotal'],
            'seller_fee' => (string) $calculation['seller_fee'],
            'seller_net' => (string) $calculation['seller_net'],
            'idempotency_key' => 'gift-card:'.$idempotencyKey,
            'ip_address' => $ipAddress,
            'metadata' => [
                'source' => 'gift_card',
                'gift_card_offer_id' => $offer->getKey(),
                'gift_card_offer_public_id' => $offer->public_id,
            ],
        ])->save();

        return $order;
    }

    /**
     * @param  array{card_amount: BigDecimal, subtotal: BigDecimal, fee: BigDecimal, total: BigDecimal, seller_fee: BigDecimal, seller_net: BigDecimal, fee_percent: BigDecimal}  $calculation
     */
    private function createOrderItem(Order $order, GiftCardOffer $offer, array $calculation): OrderItem
    {
        $item = new OrderItem;
        $item->forceFill([
            'order_id' => $order->getKey(),
            'product_id' => null,
            'title_snapshot' => __(':brand gift card', ['brand' => $offer->brand->name]),
            'image_snapshot' => $offer->brand->image,
            'quantity' => 1,
            'unit_price' => (string) $calculation['subtotal'],
            'line_total' => (string) $calculation['subtotal'],
            'currency_code' => $offer->pay_currency,
            'fulfillment_mode' => 'gift_card',
            'status' => OrderStateMap::ITEM_PENDING,
            'options' => [
                'brand' => $offer->brand->name,
                'card_amount' => (string) $calculation['card_amount'],
                'card_currency' => $offer->card_currency,
                'card_type' => $offer->card_type->value,
                'card_region' => $offer->card_region,
                'rate' => (string) $offer->rate,
            ],
        ])->save();

        return $item;
    }

    /**
     * @return array{card_amount: BigDecimal, subtotal: BigDecimal, fee: BigDecimal, total: BigDecimal, seller_fee: BigDecimal, seller_net: BigDecimal, fee_percent: BigDecimal}
     */
    private function calculate(GiftCardOffer $offer, string $amount): array
    {
        if (! $offer->brand?->is_active
            || $offer->type !== GiftCardOfferType::Sell
            || $offer->status !== GiftCardOfferStatus::Active) {
            throw GiftCardTradeException::unavailable();
        }

        $cardScale = MoneyFormatter::currency((string) $offer->card_currency)->decimals;
        $payScale = MoneyFormatter::currency((string) $offer->pay_currency)->decimals;
        $entered = MoneyMath::decimal($amount);

        if (preg_match('/^\d{1,24}(?:\.(\d+))?$/', trim($amount), $matches) !== 1
            || mb_strlen($matches[1] ?? '') > $cardScale) {
            throw GiftCardTradeException::invalidAmount();
        }

        $cardAmount = MoneyMath::round($entered, $cardScale, 'down');
        $available = MoneyMath::decimal($offer->available_amount);
        $minimum = MoneyMath::decimal($offer->min_amount);
        $maximum = $offer->max_amount !== null
            ? MoneyMath::decimal($offer->max_amount)
            : $available;

        if ($maximum->isGreaterThan($available)) {
            $maximum = $available;
        }

        if ($cardAmount->isZero()
            || $cardAmount->isLessThan($minimum)
            || $cardAmount->isGreaterThan($maximum)) {
            throw GiftCardTradeException::invalidAmount();
        }

        $subtotal = MoneyMath::round(
            $cardAmount->multipliedBy(MoneyMath::decimal($offer->rate)),
            $payScale,
            $this->roundingMode(),
        );
        $feePercent = $this->feePercent('fees.buyer_service_fee_percent', '10');
        $sellerFeePercent = $this->feePercent('fees.platform_commission_percent', '10');
        $fee = MoneyMath::percent($subtotal, $feePercent, $payScale, $this->roundingMode());
        $sellerFee = MoneyMath::percent($subtotal, $sellerFeePercent, $payScale, $this->roundingMode());
        $sellerNet = $subtotal->minus($sellerFee);

        if ($subtotal->isZero() || $sellerNet->isNegative()) {
            throw GiftCardTradeException::invalidAmount();
        }

        return [
            'card_amount' => $cardAmount,
            'subtotal' => $subtotal,
            'fee' => $fee,
            'total' => $subtotal->plus($fee),
            'seller_fee' => $sellerFee,
            'seller_net' => $sellerNet,
            'fee_percent' => $feePercent,
        ];
    }

    private function reserveAmount(GiftCardOffer $offer, BigDecimal $cardAmount): void
    {
        $available = MoneyMath::decimal($offer->available_amount)->minus($cardAmount);

        if ($available->isNegative()) {
            throw GiftCardTradeException::invalidAmount();
        }

        $offer->forceFill([
            'available_amount' => (string) $available->toScale(18, RoundingMode::Down),
            'reserved_amount' => (string) MoneyMath::decimal($offer->reserved_amount)
                ->plus($cardAmount)
                ->toScale(18, RoundingMode::Down),
        ])->save();
    }

    private function releaseReservedAmount(GiftCardOrder $giftCardOrder): void
    {
        $offer = GiftCardOffer::withTrashed()->lockForUpdate()->find($giftCardOrder->gift_card_offer_id);

        if ($offer === null) {
            return;
        }

        $amount = MoneyMath::decimal($giftCardOrder->card_amount);
        $reserved = MoneyMath::decimal($offer->reserved_amount)->minus($amount);

        if ($reserved->isNegative()) {
            throw new RuntimeException('Gift-card offer reservation does not reconcile.');
        }

        $offer->forceFill([
            'available_amount' => (string) MoneyMath::decimal($offer->available_amount)->plus($amount)
                ->toScale(18, RoundingMode::Down),
            'reserved_amount' => (string) $reserved->toScale(18, RoundingMode::Down),
        ])->save();
    }

    private function complete(string $orderUuid, ?User $buyer, bool $automatic): Order
    {
        return DB::transaction(function () use ($orderUuid, $buyer, $automatic): Order {
            [$order, $giftCardOrder] = $this->lockGiftCardOrder($orderUuid);

            if (! $automatic && (int) $order->buyer_id !== (int) $buyer?->getKey()) {
                abort(404);
            }

            if ($order->status === OrderStatus::Completed) {
                return $order;
            }

            $delivery = $order->deliveries()->lockForUpdate()->first();

            if (! in_array($order->status, [OrderStatus::Delivered, OrderStatus::AwaitingBuyerConfirmation], true)
                || $delivery === null
                || (! $automatic && $delivery->first_revealed_at === null)) {
                throw GiftCardTradeException::invalidState();
            }

            $order->refresh();

            try {
                if ($automatic) {
                    $this->funds->completeAutomatically($order, 'gift_card_auto_release');
                } else {
                    if ($buyer === null) {
                        throw GiftCardTradeException::invalidState();
                    }

                    $this->funds->complete($order, $buyer);
                }
            } catch (CheckoutException $exception) {
                throw GiftCardTradeException::checkoutFailed($exception->getMessage());
            }

            $this->moveReservedAmountToSold($giftCardOrder);
            $giftCardOrder->forceFill([
                'confirmed_at' => $automatic ? $giftCardOrder->confirmed_at : ($giftCardOrder->confirmed_at ?? now()),
                'completed_at' => now(),
            ])->save();
            $order->items()->update(['status' => 'completed']);

            User::withTrashed()->findOrFail($order->seller_id)->notify(new GiftCardOrderNotification(
                orderUuid: $order->uuid,
                title: __('Gift-card order completed'),
                body: $automatic
                    ? __('The confirmation window ended and the held payment was released to your wallet.')
                    : __('The buyer confirmed the gift card. The held payment was released to your wallet.'),
            ));

            return $order->refresh();
        }, attempts: 3);
    }

    private function moveReservedAmountToSold(GiftCardOrder $giftCardOrder): void
    {
        $offer = GiftCardOffer::withTrashed()->lockForUpdate()->find($giftCardOrder->gift_card_offer_id);

        if ($offer === null) {
            return;
        }

        $amount = MoneyMath::decimal($giftCardOrder->card_amount);
        $reserved = MoneyMath::decimal($offer->reserved_amount)->minus($amount);

        if ($reserved->isNegative()) {
            throw new RuntimeException('Gift-card offer reservation does not reconcile.');
        }

        $offer->forceFill([
            'reserved_amount' => (string) $reserved->toScale(18, RoundingMode::Down),
            'sold_amount' => (string) MoneyMath::decimal($offer->sold_amount)->plus($amount)
                ->toScale(18, RoundingMode::Down),
            'completed_orders_count' => $offer->completed_orders_count + 1,
        ])->save();
    }

    /**
     * @return array{0: Order, 1: GiftCardOrder}
     */
    private function lockGiftCardOrder(string $orderUuid): array
    {
        $order = Order::query()->where('uuid', $orderUuid)->lockForUpdate()->firstOrFail();
        $item = $order->items()->lockForUpdate()->first();
        $giftCardOrder = $item?->giftCardOrder()->lockForUpdate()->first();

        if ($item === null || $giftCardOrder === null || ($order->metadata['source'] ?? null) !== 'gift_card') {
            abort(404);
        }

        return [$order, $giftCardOrder];
    }

    private function recordTransition(
        Order $order,
        OrderStatus $from,
        OrderStatus $to,
        string $actorType,
        User $actor,
        string $reason,
    ): void {
        OrderStateTransition::query()->create([
            'order_id' => $order->getKey(),
            'from_state' => $from->value,
            'to_state' => $to->value,
            'actor_type' => $actorType,
            'actor_id' => $actor->getKey(),
            'reason_code' => $reason,
        ]);
    }

    private function isIdentityVerified(User $user): bool
    {
        return KycVerification::query()
            ->where('user_id', $user->getKey())
            ->where('subject_type', KycSubjectType::Individual->value)
            ->where('status', KycVerificationStatus::Approved)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    private function requestHash(string $publicId, string $amount): string
    {
        return hash('sha256', json_encode([
            'offer' => $publicId,
            'amount' => $amount,
        ], JSON_THROW_ON_ERROR));
    }

    private function orderNumber(string $prefix): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return $prefix.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }

    private function feePercent(string $key, string $default): BigDecimal
    {
        $setting = setting($key, $default);
        $percent = MoneyMath::tryDecimal(is_scalar($setting) ? (string) $setting : $default)
            ?? MoneyMath::decimal($default);

        return $percent->isNegative() || $percent->isGreaterThan(100)
            ? MoneyMath::decimal($default)
            : $percent;
    }

    private function roundingMode(): string
    {
        $mode = (string) setting('fees.rounding_mode', 'half_up');

        return in_array($mode, ['half_up', 'down', 'up'], true) ? $mode : 'half_up';
    }

    private function autoReleaseHours(): int
    {
        $value = setting('gift_cards.auto_release_hours', 72);

        return max(1, min(720, is_numeric($value) ? (int) $value : 72));
    }
}
