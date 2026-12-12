<?php

namespace App\Services\Marketplace\Checkout;

use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Support\Marketplace\JsonColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Places a marketplace order: validate, re-price on the server, reserve stock, create the order and its item. */
final class CheckoutService
{
    public function __construct(
        private readonly PriceQuoter $quoter,
        private readonly OrderPaymentHandler $payments,
    ) {}

    public function isOpen(): bool
    {
        return setting_bool('services.marketplace_listings.enabled', true)
            && setting_bool('payments.checkout_enabled', false)
            && $this->payments->isAvailable();
    }

    public function isOpenForCurrency(string $currency, bool $sellerRequiresPayout = false): bool
    {
        return $this->isOpen()
            && CurrencySetting::query()
                ->where('currency_code', strtoupper($currency))
                ->whereHas('currency', fn ($query) => $query->where('is_active', true))
                ->where('enabled_for_checkout', true)
                ->where('enabled_for_refunds', true)
                ->where('in_maintenance', false)
                ->when($sellerRequiresPayout, fn ($query) => $query->where('enabled_for_seller_earnings', true))
                ->exists();
    }

    public function place(User $buyer, int $productId, ?int $variantId, int $quantity, string $idempotencyKey, string $seenTotal, ?string $ip): Order
    {
        if (! $this->isOpen()) {
            throw CheckoutException::closed();
        }

        if (setting_bool('auth.email_verification_required', true)
            && method_exists($buyer, 'hasVerifiedEmail') && ! $buyer->hasVerifiedEmail()) {
            throw CheckoutException::verifyEmail();
        }

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $idempotencyKey) !== 1) {
            throw CheckoutException::invalid();
        }

        $existing = Order::query()->where('buyer_id', $buyer->getKey())->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $existing; // a double click or a retry never creates a second order
        }

        $this->throttle($buyer, $ip);

        return DB::transaction(function () use ($buyer, $productId, $variantId, $quantity, $idempotencyKey, $seenTotal, $ip): Order {
            $quote = $this->quoter->quote($productId, $variantId, $quantity, lock: true);

            if ($quote->sellerId !== null && $quote->sellerId === (int) $buyer->getKey()) {
                throw CheckoutException::ownListing();
            }

            if (! hash_equals($quote->total, $seenTotal)) {
                throw CheckoutException::priceChanged();
            }

            $reserved = $this->reserveStock($quote);
            $order = $this->createOrder($buyer, $quote, $idempotencyKey, $ip, $reserved);
            $this->createItem($order, $quote);
            $this->payments->collect($order, $buyer);

            return $order->refresh();
        });
    }

    private function throttle(User $buyer, ?string $ip): void
    {
        $max = max(1, (int) setting('orders.purchase_limit_per_minute', 6));

        foreach (["marketplace-order:user:{$buyer->getKey()}", 'marketplace-order:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw CheckoutException::tooMany(RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, 60);
        }
    }

    /** @return array<string, mixed>|null what was reserved, so it can be given back if the order is never paid */
    private function reserveStock(Quote $quote): ?array
    {
        if ($quote->stock === null) {
            return null;
        }

        $table = $quote->variantId !== null ? 'product_variants' : 'products';
        $id = $quote->variantId ?? $quote->productId;

        $affected = DB::table($table)->where('id', $id)->where('stock_quantity', '>=', $quote->quantity)
            ->decrement('stock_quantity', $quote->quantity);

        if ($affected < 1) {
            throw CheckoutException::outOfStock();
        }

        return ['table' => $table, 'id' => $id, 'quantity' => $quote->quantity];
    }

    private function createOrder(User $buyer, Quote $quote, string $key, ?string $ip, ?array $reserved): Order
    {
        $order = new Order;

        $order->forceFill([
            'uuid' => (string) Str::uuid(),
            'order_number' => $this->orderNumber(),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => $quote->sellerId,
            'status' => OrderStateMap::PENDING_PAYMENT,
            'payment_state' => OrderStateMap::PAYMENT_UNPAID,
            'fulfillment_state' => OrderStateMap::FULFILLMENT_NOT_STARTED,
            'protection_mode' => 'internal_restricted',
            'currency_code' => $quote->currency,
            'subtotal' => $quote->subtotal,
            'discount_amount' => '0',
            'fee_total' => $quote->fee,
            'tax_total' => '0',
            'total' => $quote->total,
            // seller proceeds: zero for Greenland-operated listings
            'seller_gross' => $quote->sellerId === null ? '0' : $quote->subtotal,
            'seller_fee' => $quote->sellerFee,
            'seller_net' => $quote->sellerNet,
            'idempotency_key' => $key,
            'ip_address' => $ip,
        ]);

        $order->forceFill(['metadata' => JsonColumn::encode($order, 'metadata', [
            'source' => 'marketplace',
            'stock_reserved' => $reserved,
        ])]);

        $order->save();

        return $order;
    }

    private function createItem(Order $order, Quote $quote): void
    {
        $item = new OrderItem;

        $item->forceFill([
            'order_id' => $order->getKey(),
            'product_id' => $quote->productId,
            'product_variant_id' => $quote->variantId,
            'title_snapshot' => $quote->variantName !== null ? $quote->title.' - '.$quote->variantName : $quote->title,
            'image_snapshot' => $quote->imagePath,
            'icon_snapshot' => null,
            'glyph_snapshot' => null,
            'quantity' => $quote->quantity,
            'unit_price' => $quote->unitPrice,
            'line_total' => $quote->subtotal,
            'currency_code' => $quote->currency,
            'fulfillment_mode' => $quote->fulfillmentMode,
            'status' => OrderStateMap::ITEM_PENDING,
        ]);

        $item->forceFill(['options' => JsonColumn::encode($item, 'options', [
            'variant' => $quote->variantName,
            'fee_percent' => $quote->feePercent,
        ])]);

        $item->save();
    }

    private function orderNumber(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9-]/', '', (string) setting('orders.number_prefix', 'GL-')) ?: 'GL-';

        for ($i = 0; $i < 5; $i++) {
            $number = $prefix.now()->format('ymd').'-'.Str::upper(Str::random(6));

            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        return $prefix.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }
}
