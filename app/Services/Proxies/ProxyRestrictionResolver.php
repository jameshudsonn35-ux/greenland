<?php

namespace App\Services\Proxies;

use App\Enums\ProxyRestrictionType;
use App\Models\ProxyProduct;
use App\Models\ProxyRestriction;

/**
 * Decides whether a proxy product may be sold, and how strictly.
 * Returns null when nothing restricts it. Blocked beats KYC required beats review required.
 * Whether the customer actually passed KYC is checked by the purchase flow, not here.
 */
final class ProxyRestrictionResolver
{
    public function resolve(ProxyProduct $product, bool $sellabilityAlreadyConfirmed = false): ?ProxyRestrictionType
    {
        $product->loadMissing('country');

        if (! $sellabilityAlreadyConfirmed && ! $product->isSellable()) {
            return ProxyRestrictionType::Blocked;
        }

        $country = $product->country;

        // Country-by-country launch controls (a worldwide product has no country).
        if ($country !== null
            && (! $country->is_active || ! $country->allow_checkout || $country->risk_level === 'blocked')) {
            return ProxyRestrictionType::Blocked;
        }

        $strictest = null;

        $consider = function (ProxyRestrictionType $type) use (&$strictest): void {
            if ($strictest === null || $this->severity($type) > $this->severity($strictest)) {
                $strictest = $type;
            }
        };

        ProxyRestriction::query()
            ->applicableTo($product->proxy_type, $country?->getKey())
            ->get()
            ->each(fn (ProxyRestriction $restriction) => $consider($restriction->restriction_type));

        if ($product->requires_kyc) {
            $consider(ProxyRestrictionType::KycRequired);
        }

        if ($country?->risk_level === 'high') {
            $consider(ProxyRestrictionType::ReviewRequired);
        }

        return $strictest;
    }

    public function requiresManualReview(ProxyProduct $product): bool
    {
        $product->loadMissing('country');

        return $product->country?->risk_level === 'high'
            || ProxyRestriction::query()
                ->applicableTo($product->proxy_type, $product->country?->getKey())
                ->where('restriction_type', ProxyRestrictionType::ReviewRequired->value)
                ->exists();
    }

    private function severity(ProxyRestrictionType $type): int
    {
        return match ($type) {
            ProxyRestrictionType::Blocked => 3,
            ProxyRestrictionType::KycRequired => 2,
            ProxyRestrictionType::ReviewRequired => 1,
        };
    }
}
