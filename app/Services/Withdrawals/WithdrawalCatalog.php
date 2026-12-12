<?php

namespace App\Services\Withdrawals;

use App\Enums\PaymentGatewayMode;
use App\Models\CurrencySetting;
use App\Models\FxRateSnapshot;
use App\Models\PaymentGateway;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/** Decides whether a currency can be paid out, through which gateway, and within which limits. Fails closed. */
final class WithdrawalCatalog
{
    public function open(): bool
    {
        return setting_bool('withdrawals.enabled', false);
    }

    public function setting(string $currency): ?CurrencySetting
    {
        return CurrencySetting::query()->with('currency')
            ->where('currency_code', strtoupper($currency))
            ->where('enabled_for_withdrawal', true)->where('in_maintenance', false)
            ->whereHas('currency', fn ($q) => $q->where('is_active', true))
            ->first();
    }

    public function gateway(string $currency): ?PaymentGateway
    {
        if (! $this->open()) {
            return null;
        }

        $mode = setting_bool('payments.sandbox_mode', true) ? PaymentGatewayMode::Sandbox : PaymentGatewayMode::Production;
        $currency = strtoupper($currency);

        return PaymentGateway::query()->with('provider')
            ->where('is_active', true)->where('supports_withdrawals', true)->where('mode', $mode->value)
            ->whereNotNull('provider_id')->whereNotNull('provider_account_id')
            ->orderBy('sort_order')->get()
            ->first(fn (PaymentGateway $g) => in_array($g->driver, (array) config('withdrawals.drivers', []), true)
                && in_array($currency, array_map('strtoupper', array_filter((array) $g->supported_currencies, 'is_string')), true)
                && $this->providerOk($g));
    }

    /** @return array{min: ?string, max: ?string} */
    public function limits(PaymentGateway $gateway, CurrencySetting $setting): array
    {
        $code = strtoupper($setting->currency_code);
        $mins = $this->numbers([$setting->minimum_withdrawal, data_get($gateway->config, "withdraw_limits.{$code}.min")]);
        $maxs = $this->numbers([$setting->maximum_withdrawal, data_get($gateway->config, "withdraw_limits.{$code}.max")]);

        return [
            'min' => $mins === [] ? null : (string) BigDecimal::max(...$mins),
            'max' => $maxs === [] ? null : (string) BigDecimal::min(...$maxs),
        ];
    }

    /** @return array{percent: string, fixed: string, cap: ?string}
     * @throws WithdrawalException */
    public function feeRule(PaymentGateway $gateway, CurrencySetting $setting): array
    {
        $code = strtoupper($setting->currency_code);
        $rule = data_get($gateway->config, "withdrawal_fee.by_currency.{$code}")
            ?? data_get($gateway->config, 'withdrawal_fee')
            ?? $setting->withdrawal_fee_rule ?? [];
        $rule = is_array($rule) ? $rule : [];

        return [
            'percent' => $this->amount($rule['percent'] ?? '0'),
            'fixed' => $this->amount($rule['fixed'] ?? '0'),
            'cap' => isset($rule['cap']) && $rule['cap'] !== '' ? $this->amount($rule['cap']) : null,
        ];
    }

    /** Value in the platform base currency (USD), or null when no trustworthy rate exists. Null forces manual review. */
    public function usdValue(string $amount, string $currency): ?string
    {
        $base = strtoupper((string) setting('fx.base_currency', 'USD'));
        $currency = strtoupper($currency);

        if ($currency === $base) {
            return $amount;
        }

        $snapshot = FxRateSnapshot::currentRate($base, $currency);

        if (! $snapshot || $snapshot->is_stale || ($snapshot->quality_status ?? 'ok') !== 'ok' || ! BigDecimal::of((string) $snapshot->rate)->isPositive()) {
            return null;
        }

        return (string) BigDecimal::of($amount)->dividedBy((string) $snapshot->rate, 8, RoundingMode::HalfUp);
    }

    private function providerOk(PaymentGateway $gateway): bool
    {
        $provider = $gateway->provider;

        if (! $provider || ! $provider->isUsable()) {
            return false;
        }

        // Real money needs the written provider approval recorded (blueprint, mandatory gate).
        return $gateway->mode === PaymentGatewayMode::Sandbox || $provider->commercial_approved_at !== null;
    }

    /** @param array<int, mixed> $values @return list<BigDecimal> */
    private function numbers(array $values): array
    {
        return array_values(array_map(
            fn ($v) => BigDecimal::of((string) $v),
            array_filter($values, fn ($v) => $v !== null && $v !== '' && is_numeric($v)),
        ));
    }

    private function amount(mixed $value): string
    {
        if (! is_numeric($value) || BigDecimal::of((string) $value)->isNegative()) {
            throw WithdrawalException::unavailable();
        }

        return (string) BigDecimal::of((string) $value);
    }
}