<?php

namespace App\Services\Numbers;

use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;

/** The one place that turns an offer's sell price into the amount actually charged. */
final class NumberPricing
{
    /** @return string|null the charge at the currency's precision, or null when it is not a usable price */
    public function charge(string $sellPrice, string $currency): ?string
    {
        $price = MoneyMath::tryDecimal($sellPrice);

        if ($price === null || ! $price->isPositive()) {
            return null;
        }

        $scale = MoneyFormatter::currency(strtoupper($currency))->decimals;
        $mode = in_array($m = (string) setting('fees.rounding_mode', 'half_up'), ['half_up', 'down', 'up'], true) ? $m : 'half_up';
        $charge = MoneyMath::round($price, $scale, $mode);

        return $charge->isPositive() ? (string) $charge : null;
    }
}