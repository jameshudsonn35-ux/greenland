<?php

namespace App\Services\Bills;

use App\Enums\BillAmountType;
use App\Models\BillProduct;
use App\Models\Currency;
use App\Services\Providers\Bills\Data\BillPriceQuote;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;

final class BillPricing
{
    public function quote(BillProduct $product, ?string $requestedAmount): ?BillPriceQuote
    {
        $currencyCode = strtoupper((string) $product->currency_code);
        $currency = Currency::query()
            ->where('code', $currencyCode)
            ->where('is_active', true)
            ->first();

        if ($currency === null) {
            return null;
        }

        $providerCostCurrencyCode = strtoupper((string) $product->provider_cost_currency);

        if ($providerCostCurrencyCode === '' || $providerCostCurrencyCode !== $currencyCode) {
            return null;
        }

        $scale = max(0, min(8, (int) $currency->decimal_places));
        $amount = $product->amount_type === BillAmountType::Fixed
            ? MoneyMath::tryDecimal((string) $product->fixed_amount)
            : MoneyMath::tryDecimal($requestedAmount);

        if ($amount === null || $amount->compareTo(0) <= 0) {
            return null;
        }

        if ($product->amount_type === BillAmountType::Fixed) {
            $requested = $requestedAmount !== null ? MoneyMath::tryDecimal($requestedAmount) : null;

            if ($requested !== null && $requested->compareTo($amount) !== 0) {
                return null;
            }
        } else {
            $minimum = $product->minimum_amount !== null
                ? MoneyMath::tryDecimal((string) $product->minimum_amount)
                : null;
            $maximum = $product->maximum_amount !== null
                ? MoneyMath::tryDecimal((string) $product->maximum_amount)
                : null;

            if (($minimum !== null && $amount->compareTo($minimum) < 0)
                || ($maximum !== null && $amount->compareTo($maximum) > 0)) {
                return null;
            }
        }

        $normalizedAmount = MoneyMath::round($amount, $scale);

        if ($normalizedAmount->compareTo($amount) !== 0) {
            return null;
        }

        $providerCost = $this->providerCost($product, $amount, $scale);

        if ($providerCost === null) {
            return null;
        }

        $markupPercent = MoneyMath::tryDecimal(
            (string) ($product->markup_percent ?? config('bill-payments.default_markup_percent', '0')),
        );
        $serviceFeeFixed = MoneyMath::tryDecimal((string) ($product->service_fee_fixed ?? '0'));
        $serviceFeePercent = MoneyMath::tryDecimal((string) ($product->service_fee_percent ?? '0'));

        if ($markupPercent === null || $serviceFeeFixed === null || $serviceFeePercent === null
            || $markupPercent->compareTo(0) < 0
            || $serviceFeeFixed->compareTo(0) < 0
            || $serviceFeePercent->compareTo(0) < 0) {
            return null;
        }

        $markupFee = MoneyMath::percent($providerCost, $markupPercent, $scale);
        $serviceFee = MoneyMath::round(
            $serviceFeeFixed->plus(MoneyMath::percent($amount, $serviceFeePercent, $scale)),
            $scale,
        );
        $feeAmount = MoneyMath::round($markupFee->plus($serviceFee), $scale);
        $total = MoneyMath::round($amount->plus($feeAmount), $scale);

        if ($total->compareTo($providerCost) < 0) {
            return null;
        }

        return new BillPriceQuote(
            amount: (string) $normalizedAmount,
            providerCost: (string) MoneyMath::round($providerCost, $scale),
            feeAmount: (string) $feeAmount,
            total: (string) $total,
            markupPercent: (string) $markupPercent,
            currencyCode: $currencyCode,
            providerCostCurrencyCode: $providerCostCurrencyCode,
        );
    }

    private function providerCost(BillProduct $product, BigDecimal $amount, int $scale): ?BigDecimal
    {
        if ($product->provider_cost_fixed !== null) {
            return MoneyMath::tryDecimal((string) $product->provider_cost_fixed);
        }

        if ($product->provider_cost_rate !== null) {
            $rate = MoneyMath::tryDecimal((string) $product->provider_cost_rate);

            if ($rate === null || $rate->compareTo(0) < 0) {
                return null;
            }

            return MoneyMath::round($amount->multipliedBy($rate), $scale);
        }

        return null;
    }
}
