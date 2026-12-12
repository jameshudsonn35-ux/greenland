<?php

namespace App\Services\Proxies;

use App\Enums\ProxyPricingModel;
use App\Models\Currency;
use App\Models\ProxyProduct;
use App\Support\Marketplace\MoneyMath;

class ProxyPricing
{
    public function isValidQuantity(ProxyProduct $product, string $quantity): bool
    {
        $amount = MoneyMath::tryDecimal($quantity);
        $minimum = MoneyMath::tryDecimal((string) $product->min_quantity);
        $maximum = $product->max_quantity === null
            ? null
            : MoneyMath::tryDecimal((string) $product->max_quantity);
        $step = MoneyMath::tryDecimal((string) $product->quantity_step);

        if ($amount === null || $minimum === null || $step === null
            || $step->compareTo(0) <= 0
            || $amount->compareTo($minimum) < 0
            || ($maximum !== null && $amount->compareTo($maximum) > 0)
            || $amount->minus($minimum)->remainder($step)->compareTo(0) !== 0) {
            return false;
        }

        return match ($product->pricing_model) {
            ProxyPricingModel::PerGb => true,
            ProxyPricingModel::PerIpTerm => $amount->remainder(1)->compareTo(0) === 0,
            default => false,
        };
    }

    public function quote(ProxyProduct $product, string $quantity): ?string
    {
        $amount = MoneyMath::tryDecimal($quantity);
        $unitPrice = MoneyMath::tryDecimal((string) $product->sell_price);
        $currency = Currency::query()
            ->where('code', strtoupper((string) $product->sell_currency))
            ->where('is_active', true)
            ->first();

        if ($amount === null || $unitPrice === null || $currency === null
            || $amount->compareTo(0) <= 0
            || $unitPrice->compareTo(0) <= 0) {
            return null;
        }

        return (string) MoneyMath::round(
            $unitPrice->multipliedBy($amount),
            (int) $currency->decimal_places,
        );
    }

    public function providerCost(ProxyProduct $product, string $quantity): ?string
    {
        $amount = MoneyMath::tryDecimal($quantity);
        $unitCost = MoneyMath::tryDecimal((string) $product->provider_cost);

        if ($amount === null || $unitCost === null
            || strtoupper((string) $product->provider_currency) !== strtoupper((string) $product->sell_currency)) {
            return null;
        }

        return (string) $unitCost->multipliedBy($amount);
    }

    public function trafficQuotaBytes(ProxyProduct $product, string $quantity): ?int
    {
        if ($product->pricing_model !== ProxyPricingModel::PerGb) {
            return null;
        }

        $amount = MoneyMath::tryDecimal($quantity);

        if ($amount === null) {
            return null;
        }

        $bytes = $amount->multipliedBy((int) $product->bytes_per_gb);

        if ($bytes->getScale() > 0 && $bytes->getFractionalPart()->compareTo(0) !== 0) {
            return null;
        }

        $integer = (string) $bytes->getIntegralPart();

        if (strlen(ltrim($integer, '-')) > 18) {
            return null;
        }

        return (int) $integer;
    }

    public function normalizedQuantity(string $quantity): ?string
    {
        $amount = MoneyMath::tryDecimal($quantity);

        if ($amount === null) {
            return null;
        }

        return (string) $amount->toScale(3);
    }
}
