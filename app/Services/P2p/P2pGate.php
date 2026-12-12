<?php

namespace App\Services\P2p;

use App\Models\CurrencySetting;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;

final class P2pGate
{
    public function __construct(private readonly OrderPaymentHandler $payments) {}

    public function boardIsOpen(): bool
    {
        return setting_bool('p2p.enabled', false);
    }

    public function tradingIsOpen(): bool
    {
        return $this->boardIsOpen()
            && setting_bool('p2p.trading_enabled', false)
            && setting_bool('services.p2p.enabled', false)
            && setting_bool('services.p2p.crypto_enabled', false)
            && setting_bool('payments.checkout_enabled', false)
            && $this->payments->isAvailable();
    }

    public function currencyIsAvailable(string $currency): bool
    {
        return CurrencySetting::query()
            ->where('currency_code', strtoupper($currency))
            ->whereHas('currency', fn ($query) => $query->where('is_active', true))
            ->where('enabled_for_checkout', true)
            ->where('enabled_for_refunds', true)
            ->where('enabled_for_seller_earnings', true)
            ->where('in_maintenance', false)
            ->exists();
    }
}
