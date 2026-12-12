<?php

namespace App\Services\Deposits;

use App\Enums\PaymentGatewayMode;
use App\Models\CurrencySetting;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Support\Deposits\GatewayLogo;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/** Decides which gateways and currencies a user may deposit with. Everything fails closed. */
final class DepositCatalog
{
    public function __construct(private readonly DepositGatewayManager $manager) {}

    public function open(): bool
    {
        return setting_bool('deposits.enabled', false);
    }

    /** @return Collection<int, PaymentGateway> */
    public function gateways(?User $user = null): Collection
    {
        if (! $this->open()) {
            return collect();
        }

        $mode = setting_bool('payments.sandbox_mode', true) ? PaymentGatewayMode::Sandbox : PaymentGatewayMode::Production;

        return PaymentGateway::query()
            ->with(['provider', 'providerAccount'])
            ->where('is_active', true)->where('supports_deposits', true)->where('mode', $mode->value)
            ->whereNotNull('provider_id')->whereNotNull('provider_account_id')
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->filter(fn (PaymentGateway $g) => $this->manager->supports($g)
                && $this->providerOk($g)
                && $this->countryOk($g, $user)
                && $this->ready($g))
            ->values();
    }

    /** @return Collection<string, CurrencySetting> keyed by currency code */
    public function currencySettings(): Collection
    {
        return CurrencySetting::query()->with('currency')
            ->where('enabled_for_deposit', true)->where('in_maintenance', false)
            ->whereHas('currency', fn ($q) => $q->where('is_active', true))
            ->get()
            ->keyBy(fn (CurrencySetting $s) => strtoupper($s->currency_code));
    }

    /** @return array{0: PaymentGateway, 1: CurrencySetting}
     * @throws DepositException */
    public function resolve(?User $user, int $gatewayId, string $currency): array
    {
        $gateway = $this->gateways($user)->firstWhere('id', $gatewayId);
        $setting = $this->currencySettings()->get(strtoupper($currency));

        if (! $gateway || ! $setting || ! in_array(strtoupper($currency), $this->supportedCodes($gateway), true)) {
            throw DepositException::unavailable();
        }

        $limits = $this->limits($gateway, $setting);

        // Fail closed: a currency without BOTH a minimum and a maximum cannot take deposits.
        if ($limits['min'] === null || $limits['max'] === null) {
            throw DepositException::unavailable();
        }

        return [$gateway, $setting];
    }

    /** @return array{min: ?string, max: ?string} */
    public function limits(PaymentGateway $gateway, CurrencySetting $setting): array
    {
        $code = strtoupper($setting->currency_code);
        $single = count($this->supportedCodes($gateway)) === 1;
        $mins = $this->numbers([$setting->minimum_deposit, data_get($gateway->config, "limits.{$code}.min"), $single ? $gateway->minimum_amount : null]);
        $maxs = $this->numbers([$setting->maximum_deposit, data_get($gateway->config, "limits.{$code}.max"), $single ? $gateway->maximum_amount : null]);

        return [
            'min' => $mins === [] ? null : (string) BigDecimal::max(...$mins),
            'max' => $maxs === [] ? null : (string) BigDecimal::min(...$maxs),
        ];
    }

    /** Optional cap per user per currency over the last 24 hours: gateway config limits.{CODE}.daily */
    public function dailyLimit(PaymentGateway $gateway, CurrencySetting $setting): ?string
    {
        $value = data_get($gateway->config, 'limits.'.strtoupper($setting->currency_code).'.daily');

        return is_numeric($value) && (float) $value > 0 ? (string) BigDecimal::of((string) $value) : null;
    }

    /** @return array{percent: string, fixed: string, cap: ?string}
     * @throws DepositException */
    public function feeRule(PaymentGateway $gateway, CurrencySetting $setting): array
    {
        $code = strtoupper($setting->currency_code);
        $rule = data_get($gateway->config, "fee.by_currency.{$code}") ?? data_get($gateway->config, 'fee') ?? $setting->deposit_fee_rule ?? [];
        $rule = is_array($rule) ? $rule : [];

        return [
            'percent' => $this->amount($rule['percent'] ?? '0'),
            'fixed' => $this->amount($rule['fixed'] ?? '0'),
            'cap' => isset($rule['cap']) && $rule['cap'] !== '' ? $this->amount($rule['cap']) : null,
        ];
    }

    public function processingTime(PaymentGateway $gateway): ?string
    {
        $value = data_get($gateway->config, 'processing_time');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Shortcut amounts for the page. Uses gateway config quick.{CODE} when set, otherwise multiples of the
     * currency's own minimum rounded to tidy numbers, always inside [min, max].
     *
     * @return list<string>
     */
    public function quick(PaymentGateway $gateway, CurrencySetting $setting, string $min, string $max): array
    {
        $code = strtoupper($setting->currency_code);
        $decimals = (int) $setting->currency->decimal_places;
        $explicit = data_get($gateway->config, "quick.{$code}");
        $values = [];

        if (is_array($explicit)) {
            foreach ($explicit as $v) {
                if (is_numeric($v)) {
                    $values[] = (float) $v;
                }
            }
        } else {
            foreach ([1, 5, 10, 25, 50] as $multiple) {
                $values[] = $this->nice((float) $min * $multiple);
            }
        }

        $out = [];

        foreach ($values as $v) {
            if ($v < (float) $min || $v > (float) $max) {
                continue;
            }

            $label = $decimals === 0 ? (string) (int) round($v) : rtrim(rtrim(number_format($v, $decimals, '.', ''), '0'), '.');
            $out[$label] = $label;
        }

        return array_slice(array_values($out), 0, 5);
    }

    /** The only shape handed to the browser. Never includes provider ids, keys or the raw config. */
    public function options(?User $user): array
    {
        $settings = $this->currencySettings();
        $gateways = [];

        foreach ($this->gateways($user) as $gateway) {
            $currencies = [];

            foreach ($this->supportedCodes($gateway) as $code) {
                $setting = $settings->get($code);

                if (! $setting) {
                    continue;
                }

                try {
                    $rule = $this->feeRule($gateway, $setting);
                } catch (DepositException) {
                    continue;
                }

                $limits = $this->limits($gateway, $setting);

                if ($limits['min'] === null || $limits['max'] === null) {
                    continue;   // fail closed
                }

                $label = fn (?string $v) => $v === null ? null : MoneyFormatter::format(MoneyMath::normalize($v), $code);
                $currencies[] = [
                    'code' => $code,
                    'symbol' => (string) $setting->currency->symbol,
                    'decimals' => (int) $setting->currency->decimal_places,
                    'min' => $limits['min'], 'max' => $limits['max'],
                    'min_label' => $label($limits['min']), 'max_label' => $label($limits['max']),
                    'quick' => $this->quick($gateway, $setting, $limits['min'], $limits['max']),
                    'fee_percent' => $rule['percent'], 'fixed_fee' => $rule['fixed'],
                    'fixed_fee_label' => BigDecimal::of($rule['fixed'])->isZero() ? null : $label($rule['fixed']),
                ];
            }

            if ($currencies === []) {
                continue;
            }

            $gateways[] = [
                'id' => (int) $gateway->getKey(),
                'name' => (string) $gateway->name,
                'type' => ucfirst(str_replace('_', ' ', $gateway->type->value)),
                'logo' => GatewayLogo::url($gateway->logo),
                'description' => $gateway->description,
                'instructions' => $gateway->instructions,
                'processing_time' => $this->processingTime($gateway),
                'sandbox' => $gateway->mode === PaymentGatewayMode::Sandbox,
                'refunds' => (bool) $gateway->supports_refunds,
                'currencies' => $currencies,
            ];
        }

        return $gateways;
    }

    /** @return list<string> */
    private function supportedCodes(PaymentGateway $gateway): array
    {
        return array_values(array_unique(array_map(
            fn ($c) => strtoupper((string) $c),
            array_filter((array) $gateway->supported_currencies, 'is_string'),
        )));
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

    private function countryOk(PaymentGateway $gateway, ?User $user): bool
    {
        $allowed = array_map('strtoupper', array_filter((array) $gateway->allowed_countries, 'is_string'));
        $blocked = array_map('strtoupper', array_filter((array) $gateway->blocked_countries, 'is_string'));
        $country = strtoupper((string) data_get($user, 'country_code', ''));

        if ($country !== '' && in_array($country, $blocked, true)) {
            return false;
        }

        return $allowed === [] || ($country !== '' && in_array($country, $allowed, true));
    }

    private function ready(PaymentGateway $gateway): bool
    {
        try {
            $this->manager->adapter($gateway)->assertReady();

            return true;
        } catch (DepositGatewayException $exception) {
            Log::notice('deposit: gateway hidden because it is not ready', [
                'gateway' => $gateway->slug,
                'kind' => $exception->kind,
            ]);

            return false;
        }
    }

    /** Rounds UP to 1, 2, 2.5, 5 or 10 times a power of ten, so shortcuts look like real amounts. */
    private function nice(float $value): float
    {
        if ($value <= 0) {
            return 0.0;
        }

        $magnitude = 10 ** floor(log10($value));
        $normal = $value / $magnitude;

        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($normal <= $step + 1e-9) {
                return $step * $magnitude;
            }
        }

        return 10 * $magnitude;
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
            throw DepositException::unavailable();
        }

        return (string) BigDecimal::of((string) $value);
    }
}