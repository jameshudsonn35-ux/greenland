<?php

declare(strict_types=1);

namespace App\Services\Gifts;

use App\Enums\GiftDeliveryEventSource;
use App\Enums\GiftDeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Gift;
use App\Models\GiftDelivery;
use App\Models\GiftDeliveryEvent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Marketplace\Checkout\OrderStateMap;
use App\Support\Gifts\GiftRecipient;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class GiftOrderService
{
    public function __construct(
        private readonly GiftPricing $pricing,
        private readonly GiftRecipient $recipient,
        private readonly OrderPaymentHandler $payments,
        private readonly OrderFundsLifecycleService $funds,
    ) {}

    /**
     * @param  array<int|string, int|string>  $selection
     */
    public function quote(Gift $gift, int $quantity, array $selection, ?string $countryCode = null): GiftQuote
    {
        return $this->pricing->quote($gift, $quantity, $selection, $countryCode);
    }

    /**
     * @param  array<int|string, int|string>  $selection
     * @param  array<string, mixed>  $recipientInput
     *
     * @throws CheckoutException
     * @throws ValidationException
     */
    public function place(
        User $buyer,
        int $giftId,
        int $quantity,
        array $selection,
        array $recipientInput,
        string $idempotencyKey,
    ): Order {
        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $idempotencyKey) !== 1) {
            throw CheckoutException::invalid();
        }

        $recipient = $this->recipient->normalizeInput($recipientInput);
        $requestHash = $this->requestHash($giftId, $quantity, $selection, $recipient);
        $storedKey = 'gift:'.$idempotencyKey;

        if ($existing = $this->existingOrder($buyer, $storedKey, $requestHash)) {
            return $existing;
        }

        if (setting_bool('auth.email_verification_required', true) && ! $buyer->hasVerifiedEmail()) {
            throw CheckoutException::verifyEmail();
        }

        if (! $this->payments->isAvailable() || ! setting_bool('payments.checkout_enabled', false)) {
            throw CheckoutException::closed();
        }

        $gift = Gift::query()
            ->purchasable()
            ->with(['category', 'optionGroups.values'])
            ->find($giftId);

        if ($gift === null) {
            throw CheckoutException::unavailable();
        }

        $recipient = $this->recipient->validate($gift, $recipient);
        $this->pricing->quote($gift, $quantity, $selection, $recipient['country_code']);

        $limiter = 'gift-place:'.$buyer->getKey();

        if (RateLimiter::tooManyAttempts($limiter, 8)) {
            throw CheckoutException::tooMany(RateLimiter::availableIn($limiter));
        }

        RateLimiter::hit($limiter, 60);

        try {
            return DB::transaction(function () use ($buyer, $giftId, $quantity, $selection, $recipient, $storedKey, $requestHash): Order {
                if ($existing = $this->existingOrder($buyer, $storedKey, $requestHash)) {
                    return $existing;
                }

                $gift = Gift::query()
                    ->purchasable()
                    ->with(['category', 'optionGroups.values'])
                    ->lockForUpdate()
                    ->find($giftId);

                if ($gift === null) {
                    throw CheckoutException::unavailable();
                }

                $recipient = $this->recipient->validate($gift, $recipient);
                $quote = $this->pricing->quote($gift, $quantity, $selection, $recipient['country_code']);

                if ($gift->stock_quantity !== null) {
                    if ($gift->stock_quantity < $quantity) {
                        throw CheckoutException::outOfStock();
                    }

                    $gift->decrement('stock_quantity', $quantity);
                }

                $order = new Order;
                $order->forceFill([
                    'uuid' => (string) Str::uuid(),
                    'order_number' => $this->orderNumber(),
                    'buyer_id' => $buyer->getKey(),
                    'seller_id' => null,
                    'status' => OrderStateMap::PENDING_PAYMENT,
                    'payment_state' => OrderStateMap::PAYMENT_UNPAID,
                    'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
                    'protection_mode' => 'internal_restricted',
                    'currency_code' => $quote->currency,
                    'subtotal' => $quote->subtotal,
                    'discount_amount' => '0',
                    'fee_total' => $quote->deliveryFee,
                    'tax_total' => '0',
                    'total' => $quote->total,
                    'seller_gross' => '0',
                    'seller_fee' => '0',
                    'seller_net' => '0',
                    'idempotency_key' => $storedKey,
                    'ip_address' => request()->ip(),
                ]);

                $metadata = [
                    'source' => 'gift',
                    'gift_id' => $gift->getKey(),
                    'request_hash' => $requestHash,
                ];

                if ($gift->stock_quantity !== null) {
                    $metadata['stock_reserved'] = [
                        'table' => 'gifts',
                        'id' => $gift->getKey(),
                        'quantity' => $quantity,
                    ];
                }

                $order->forceFill(['metadata' => JsonColumn::encode($order, 'metadata', $metadata)]);
                $order->save();

                $item = new OrderItem;
                $item->forceFill([
                    'order_id' => $order->getKey(),
                    'gift_id' => $gift->getKey(),
                    'title_snapshot' => $gift->name,
                    'image_snapshot' => $gift->image_path,
                    'icon_snapshot' => 'gift',
                    'quantity' => $quantity,
                    'unit_price' => $quote->unitPrice,
                    'line_total' => $quote->subtotal,
                    'currency_code' => $quote->currency,
                    'fulfillment_mode' => 'physical_gift',
                    'status' => OrderStateMap::ITEM_PENDING,
                ]);
                $item->forceFill(['options' => JsonColumn::encode($item, 'options', [
                    'gift_id' => $gift->getKey(),
                    'gift_slug' => $gift->slug,
                    'selected_options' => $quote->options,
                ])]);
                $item->save();

                $delivery = GiftDelivery::query()->create([
                    'order_item_id' => $item->getKey(),
                    'country_code' => $recipient['country_code'],
                    'address_ciphertext' => $recipient,
                    'address_confirmed_at' => now(),
                    'address_retention_until' => now()->addDays(90),
                    'status' => GiftDeliveryStatus::Pending,
                    'currency_code' => $quote->currency,
                    'delivery_fee_amount' => $quote->deliveryFee,
                ]);

                $this->payments->collect($order, $buyer);

                GiftDeliveryEvent::query()->create([
                    'gift_delivery_id' => $delivery->getKey(),
                    'previous_status' => null,
                    'status' => GiftDeliveryStatus::Pending,
                    'source' => GiftDeliveryEventSource::System,
                    'actor_type' => 'customer',
                    'actor_id' => $buyer->getKey(),
                    'note' => __('Gift order placed and paid from wallet.'),
                    'occurred_at' => now(),
                ]);

                $gift->increment('sold_count', $quantity);

                return $order->refresh()->load(['items.giftDelivery']);
            }, attempts: 3);
        } catch (QueryException $exception) {
            if ($existing = $this->existingOrder($buyer, $storedKey, $requestHash)) {
                return $existing;
            }

            throw $exception;
        }
    }

    public function cancel(User $buyer, int $orderId): Order
    {
        return DB::transaction(function () use ($buyer, $orderId): Order {
            $order = Order::query()
                ->whereKey($orderId)
                ->where('buyer_id', $buyer->getKey())
                ->where('metadata->source', 'gift')
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status !== OrderStatus::Paid) {
                throw CheckoutException::notRefundable();
            }

            $item = $order->items()
                ->whereNotNull('gift_id')
                ->where('fulfillment_mode', 'physical_gift')
                ->lockForUpdate()
                ->firstOrFail();
            $delivery = GiftDelivery::query()
                ->where('order_item_id', $item->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $delivery->status->customerCanCancel()) {
                throw CheckoutException::notRefundable();
            }

            $this->funds->refundBeforeFulfillment($order, $buyer);
            $previousStatus = $delivery->status;
            $delivery->forceFill([
                'status' => GiftDeliveryStatus::Canceled,
                'canceled_at' => now(),
            ])->save();
            $item->forceFill(['status' => OrderStateMap::ITEM_CANCELED])->save();

            GiftDeliveryEvent::query()->create([
                'gift_delivery_id' => $delivery->getKey(),
                'previous_status' => $previousStatus,
                'status' => GiftDeliveryStatus::Canceled,
                'source' => GiftDeliveryEventSource::System,
                'actor_type' => 'customer',
                'actor_id' => $buyer->getKey(),
                'note' => __('Order cancelled by the customer.'),
                'occurred_at' => now(),
            ]);

            return $order->refresh()->load(['items.giftDelivery.events']);
        }, attempts: 3);
    }

    private function existingOrder(User $buyer, string $idempotencyKey, string $requestHash): ?Order
    {
        $order = Order::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($order === null) {
            return null;
        }

        if ((int) $order->buyer_id !== (int) $buyer->getKey()
            || ($order->metadata['request_hash'] ?? null) !== $requestHash
            || ($order->metadata['source'] ?? null) !== 'gift') {
            throw CheckoutException::invalid();
        }

        return $order->load(['items.giftDelivery']);
    }

    /**
     * @param  array<int|string, int|string>  $selection
     * @param  array<string, mixed>  $recipient
     */
    private function requestHash(int $giftId, int $quantity, array $selection, array $recipient): string
    {
        ksort($selection);
        ksort($recipient);

        return hash('sha256', json_encode([
            'gift_id' => $giftId,
            'quantity' => $quantity,
            'selection' => $selection,
            'recipient' => $recipient,
        ], JSON_THROW_ON_ERROR));
    }

    private function orderNumber(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return $prefix.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }
}
