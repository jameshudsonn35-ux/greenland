<?php

namespace App\Services\Marketplace\Checkout;

use App\Models\CurrencySetting;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/** The only place a price is computed. Always from the database, never from anything the browser sent. */
final class PriceQuoter
{
    public function quote(int $productId, ?int $variantId, int $quantity, bool $lock = false): Quote
    {
        if (setting_bool('tax.enabled', false)) {
            throw CheckoutException::taxUnsupported();
        }

        $product = DB::table('products as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.id', $productId)
            ->where('p.status', 'active')
            ->whereNull('p.deleted_at')->whereNull('c.deleted_at')
            ->where('c.is_active', true)
            ->where(fn ($w) => $w->whereNull('p.published_at')->orWhere('p.published_at', '<=', now()))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first(['p.id', 'p.seller_id', 'p.title', 'p.currency_code', 'p.price', 'p.stock_quantity', 'p.min_quantity', 'p.max_quantity', 'p.fulfillment_mode', 'p.media_type', 'p.image']);

        if ($product === null) {
            throw CheckoutException::unavailable();
        }

        $currencySetting = CurrencySetting::query()
            ->where('currency_code', strtoupper((string) $product->currency_code))
            ->whereHas('currency', fn ($query) => $query->where('is_active', true))
            ->first();

        if ($currencySetting === null
            || ! $currencySetting->enabled_for_checkout
            || ! $currencySetting->enabled_for_refunds
            || $currencySetting->in_maintenance
            || ($product->seller_id !== null && ! $currencySetting->enabled_for_seller_earnings)) {
            throw CheckoutException::currencyUnavailable();
        }

        $variants = DB::table('product_variants')
            ->where('product_id', $product->id)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get(['id', 'name', 'price', 'stock_quantity']);

        $variant = null;

        if ($variants->isNotEmpty()) {
            $variant = $variantId === null ? $variants->first() : $variants->firstWhere('id', $variantId);

            if ($variant === null) {
                throw CheckoutException::variantInvalid();
            }
        } elseif ($variantId !== null) {
            throw CheckoutException::variantInvalid();
        }

        $unit = MoneyMath::tryDecimal($variant->price ?? $product->price);

        if ($unit === null || $unit->isZero()) {
            throw CheckoutException::unavailable();
        }

        $stock = $variant !== null
            ? ($variant->stock_quantity !== null ? (int) $variant->stock_quantity : null)
            : ($product->stock_quantity !== null ? (int) $product->stock_quantity : null);

        $min = max(1, (int) $product->min_quantity);
        $max = min(
            $product->max_quantity !== null ? (int) $product->max_quantity : PHP_INT_MAX,
            max(1, (int) setting('orders.max_quantity_per_item', 100)),
            (int) config('marketplace.hard_max_quantity', 500),
            $stock ?? PHP_INT_MAX,
        );

        if ($stock !== null && $stock < $min) {
            throw CheckoutException::outOfStock();
        }

        if ($quantity < $min || $quantity > $max) {
            throw CheckoutException::quantity($min, max($min, $max));
        }

        $scale = MoneyFormatter::currency((string) $product->currency_code)->decimals;
        $mode = in_array($m = (string) setting('fees.rounding_mode', 'half_up'), ['half_up', 'down', 'up'], true) ? $m : 'half_up';

        $subtotal = MoneyMath::round($unit->multipliedBy($quantity), $scale, $mode);
        $feePercent = $this->percent('fees.buyer_service_fee_percent', '10');
        $fee = MoneyMath::percent($subtotal, $feePercent, $scale, $mode);
        $sellerFee = $product->seller_id === null
            ? MoneyMath::round('0', $scale)
            : MoneyMath::percent($subtotal, $this->percent('fees.platform_commission_percent', '10'), $scale, $mode);
        $sellerNet = $product->seller_id === null ? MoneyMath::round('0', $scale) : $subtotal->minus($sellerFee);

        return new Quote(
            productId: (int) $product->id,
            variantId: $variant !== null ? (int) $variant->id : null,
            sellerId: $product->seller_id !== null ? (int) $product->seller_id : null,
            title: (string) $product->title,
            variantName: $variant !== null ? (string) $variant->name : null,
            imagePath: ($product->media_type ?? 'none') === 'image' ? ($product->image ?: null) : null,
            currency: strtoupper((string) $product->currency_code),
            unitPrice: (string) $unit,
            quantity: $quantity,
            subtotal: (string) $subtotal,
            feePercent: (string) $feePercent,
            fee: (string) $fee,
            total: (string) $subtotal->plus($fee),
            sellerFee: (string) $sellerFee,
            sellerNet: (string) $sellerNet,
            fulfillmentMode: (string) $product->fulfillment_mode,
            stock: $stock,
            minQuantity: $min,
            maxQuantity: max($min, $max),
        );
    }

    private function percent(string $key, string $default): BigDecimal
    {
        $raw = setting($key, $default);
        $value = MoneyMath::tryDecimal(is_scalar($raw) ? (string) $raw : $default) ?? MoneyMath::decimal($default);

        return $value->isGreaterThan(100) ? MoneyMath::decimal($default) : $value;
    }
}
