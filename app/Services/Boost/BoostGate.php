<?php

namespace App\Services\Boost;

use App\Services\Boost\Contracts\BoostFunds;

/** null = open. Otherwise the reason ordering is closed. */
final class BoostGate
{
    public function __construct(private readonly BoostFunds $funds, private readonly BoostProviderManager $providers) {}

    public function reason(): ?string
    {
        if (! setting_bool('services.social_boost.enabled', false)
            || ! setting_bool('services.social_engagement.enabled', false)) {
            return __('Social media boosting is not available yet.');
        }

        if (! setting_bool('boost.compliance_approved', false)) {
            return __('Boosting is waiting for compliance approval.');
        }

        if (! setting_bool('payments.checkout_enabled', false) || ! $this->funds->isAvailable()) {
            return __('Ordering is not open yet.');
        }

        if ($this->providers->default() === null) {
            return __('No fulfilment provider is available right now. Please try again later.');
        }

        return null;
    }

    public function open(): bool
    {
        return $this->reason() === null;
    }
}