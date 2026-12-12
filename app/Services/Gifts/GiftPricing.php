<?php

declare(strict_types=1);

namespace App\Services\Gifts;

use App\Enums\GiftDeliveryFeePer;
use App\Models\Gift;
use App\Services\Marketplace\Checkout\CheckoutException;
use Illuminate\Validation\ValidationException;

final class GiftPricing
{
    /**
     * @param  array<int|string, int|string>  $selection
     *
     * @throws CheckoutException
     * @throws ValidationException
     */
    public function quote(Gift $gift, int $quantity, array $selection, ?string $countryCode = null): GiftQuote
    {
        if (! $gift->exists || ! $gift->is_active || ! $gift->category?->is_active) {
            throw CheckoutException::unavailable();
        }

        $maxPerOrder = (int) $gift->max_per_order;

        if ($maxPerOrder < 1) {
            throw CheckoutException::unavailable();
        }

        if ($quantity < 1 || $quantity > $maxPerOrder) {
            throw CheckoutException::quantity(1, $maxPerOrder);
        }

        if ($gift->stock_quantity !== null && $quantity > $gift->stock_quantity) {
            throw CheckoutException::outOfStock();
        }

        if ($countryCode !== null && ! $gift->deliversTo($countryCode)) {
            throw ValidationException::withMessages([
                'country_code' => __('This gift is not available for delivery to that country.'),
            ]);
        }

        $groups = $gift->optionGroups()->with('values')->get();
        $validGroupIds = $groups->modelKeys();

        foreach (array_keys($selection) as $groupId) {
            if (! is_numeric($groupId) || ! in_array((int) $groupId, $validGroupIds, true)) {
                throw CheckoutException::variantInvalid();
            }
        }

        $optionDeltaMinor = 0;
        $options = [];

        foreach ($groups as $group) {
            $selectedValueId = $selection[$group->getKey()] ?? null;

            if ($selectedValueId === null || $selectedValueId === '') {
                if ($group->is_required) {
                    throw CheckoutException::variantInvalid();
                }

                continue;
            }

            if (! is_numeric($selectedValueId)) {
                throw CheckoutException::variantInvalid();
            }

            $value = $group->values->first(
                fn ($candidate): bool => (int) $candidate->getKey() === (int) $selectedValueId
                    && $candidate->is_available,
            );

            if ($value === null) {
                throw CheckoutException::variantInvalid();
            }

            $optionDeltaMinor += (int) $value->price_delta_minor;
            $options[] = [
                'group' => (string) $group->name,
                'value' => (string) $value->label,
                'price_delta_minor' => (int) $value->price_delta_minor,
            ];
        }

        $currency = strtoupper((string) $gift->currency_code);
        $unitMinor = (int) $gift->price_minor + $optionDeltaMinor;

        if ($unitMinor <= 0) {
            throw CheckoutException::variantInvalid();
        }

        $subtotalMinor = $unitMinor * $quantity;
        $deliveryFeeMinor = (int) $gift->delivery_fee_minor;

        if ($gift->free_delivery_over_minor !== null && $subtotalMinor >= $gift->free_delivery_over_minor) {
            $deliveryFeeMinor = 0;
        } elseif ($gift->delivery_fee_per === GiftDeliveryFeePer::Item) {
            $deliveryFeeMinor *= $quantity;
        }

        return new GiftQuote(
            giftId: (int) $gift->getKey(),
            quantity: $quantity,
            currency: $currency,
            unitPrice: $gift->decimalFromMinor($unitMinor),
            subtotal: $gift->decimalFromMinor($subtotalMinor),
            deliveryFee: $gift->decimalFromMinor($deliveryFeeMinor),
            total: $gift->decimalFromMinor($subtotalMinor + $deliveryFeeMinor),
            options: $options,
        );
    }
}
