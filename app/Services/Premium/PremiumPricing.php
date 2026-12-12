<?php

declare(strict_types=1);

namespace App\Services\Premium;

use App\Models\PremiumPlan;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;

final class PremiumPricing
{
    public function quote(PremiumPlan $plan, int $quantity): PremiumQuote
    {
        if (! $plan->isPurchasable()) {
            throw CheckoutException::unavailable();
        }

        if ($quantity < 1 || $quantity > $plan->max_quantity) {
            throw CheckoutException::quantity(1, max(1, $plan->max_quantity));
        }

        $currency = strtoupper((string) $plan->currency_code);
        $precision = MoneyFormatter::currency($currency)->decimals;
        $unitPrice = MoneyMath::round($plan->price, $precision);
        $subtotal = MoneyMath::round($unitPrice->multipliedBy($quantity), $precision);
        $fee = MoneyMath::round(MoneyMath::decimal($plan->service_fee)->multipliedBy($quantity), $precision);

        return new PremiumQuote(
            planId: (int) $plan->getKey(),
            quantity: $quantity,
            currency: $currency,
            unitPrice: (string) $unitPrice,
            subtotal: (string) $subtotal,
            fee: (string) $fee,
            total: (string) $subtotal->plus($fee),
        );
    }
}
