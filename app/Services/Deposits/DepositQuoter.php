<?php

namespace App\Services\Deposits;

use App\Models\User;
use App\Models\Deposit;
use App\Models\Currency;
use App\Models\FxQuote;
use App\Models\FxRateSnapshot;
use App\Models\Setting;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;

/** Exact decimal maths only. The fee is added on top and rounded UP to the currency's smallest unit. */
final class DepositQuoter
{
    public function __construct(private readonly DepositCatalog $catalog) {}

    /** @throws DepositException */
    public function quote(?User $user, int $gatewayId, string $currency, string $amount, ?FxQuote $fxQuote = null): DepositQuote
    {
        $currency = strtoupper(trim($currency));
        $amount = trim($amount);
        [$gateway, $setting] = $this->catalog->resolve($user, $gatewayId, $currency);
        $decimals = (int) $setting->currency->decimal_places;

        if (preg_match('/^\d{1,12}(\.\d{1,8})?$/', $amount) !== 1) {
            throw DepositException::message(__('Enter a valid amount.'));
        }

        $value = BigDecimal::of($amount);

        $decimalPosition = strpos($amount, '.');
        $scale = $decimalPosition === false ? 0 : strlen(rtrim(substr($amount, $decimalPosition + 1), '0'));

        if ($scale > $decimals) {
            throw DepositException::message(__('Use at most :n decimal places for :c.', ['n' => $decimals, 'c' => $currency]));
        }

        $value = $value->toScale($decimals);

        if ($value->isZero()) {
            throw DepositException::message(__('Enter an amount greater than zero.'));
        }

        $limits = $this->catalog->limits($gateway, $setting);

        if ($limits['min'] !== null && $value->isLessThan($limits['min'])) {
            throw DepositException::message(__('The minimum deposit is :a.', ['a' => MoneyFormatter::format(MoneyMath::normalize($limits['min']), $currency)]));
        }

        if ($limits['max'] !== null && $value->isGreaterThan($limits['max'])) {
            throw DepositException::message(__('The maximum deposit is :a.', ['a' => MoneyFormatter::format(MoneyMath::normalize($limits['max']), $currency)]));
        }

        if ($user !== null && ($daily = $this->catalog->dailyLimit($gateway, $setting)) !== null) {
            $used = Deposit::query()
                ->where('user_id', $user->getKey())->where('currency_code', $currency)
                ->whereIn('status', ['created', 'awaiting_payment', 'pending_verification', 'under_review', 'confirmed'])
                ->where('created_at', '>', now()->subDay())
                ->pluck('requested_amount')
                ->reduce(fn (BigDecimal $carry, $v) => $carry->plus((string) $v), BigDecimal::zero());
            $remaining = BigDecimal::of($daily)->minus($used);

            if ($value->isGreaterThan($remaining)) {
                throw DepositException::message($remaining->isPositive()
                    ? __('You can add up to :a more in the next 24 hours.', ['a' => MoneyFormatter::format(MoneyMath::normalize((string) $remaining), $currency)])
                    : __('You have reached the daily deposit limit for :c. Please try again later.', ['c' => $currency]));
            }
        }

        $rule = $this->catalog->feeRule($gateway, $setting);
        $fee = $value->multipliedBy($rule['percent'])->dividedBy(100, $decimals, RoundingMode::Up)
            ->plus(BigDecimal::of($rule['fixed']))
            ->toScale($decimals, RoundingMode::Up);

        if ($rule['cap'] !== null && $fee->isGreaterThan($rule['cap'])) {
            $fee = BigDecimal::of($rule['cap'])->toScale($decimals, RoundingMode::Up);
        }

        $walletCurrency = strtoupper((string) Setting::get('currency.accounting', 'USD'));
        $fxBaseCurrency = strtoupper((string) Setting::get('fx.base_currency', config('fx.base_currency', 'USD')));

        if ($walletCurrency !== $fxBaseCurrency || ! Currency::query()->where('code', $walletCurrency)->exists()) {
            throw DepositException::unavailable();
        }

        if ($fxQuote !== null) {
            if (
                (int) $fxQuote->user_id !== (int) $user?->getKey()
                || $fxQuote->purpose !== 'deposit'
                || $fxQuote->base_currency !== $walletCurrency
                || $fxQuote->quote_currency !== $currency
                || ! BigDecimal::of((string) $fxQuote->quote_amount)->isEqualTo($value)
                || ! BigDecimal::of((string) $fxQuote->rate)->isPositive()
            ) {
                throw DepositException::message(__('Your exchange quote is invalid. Refresh the amount and try again.'));
            }

            $walletCredit = BigDecimal::of((string) $fxQuote->base_amount);
            $rate = (string) $fxQuote->rate;
            $fxProviderId = $fxQuote->fx_provider_id;
            $rateObservedAt = $fxQuote->rate_observed_at;
        } elseif ($currency === $walletCurrency) {
            $walletCredit = $value->toScale(MoneyFormatter::currency($walletCurrency)->decimals);
            $rate = '1';
            $fxProviderId = null;
            $rateObservedAt = now();
        } else {
            $maxStalenessMinutes = max(1, (int) Setting::get(
                'fx.max_staleness_minutes',
                config('fx.max_staleness_minutes', 1560),
            ));

            $snapshot = FxRateSnapshot::query()
                ->pair($walletCurrency, $currency)
                ->where('is_stale', false)
                ->where('quality_status', 'ok')
                ->where('provider_observed_at', '>=', now()->subMinutes($maxStalenessMinutes))
                ->orderByDesc('provider_observed_at')
                ->orderByDesc('fetched_at')
                ->first();

            if ($snapshot === null || ! BigDecimal::of((string) $snapshot->rate)->isPositive()) {
                throw DepositException::message(__('Currency conversion is temporarily unavailable. Please try again later.'));
            }

            $walletDecimals = MoneyFormatter::currency($walletCurrency)->decimals;
            $walletCredit = $value->dividedBy((string) $snapshot->rate, $walletDecimals, RoundingMode::HalfUp);
            $rate = (string) $snapshot->rate;
            $fxProviderId = (int) $snapshot->fx_provider_id;
            $rateObservedAt = $snapshot->provider_observed_at;
        }

        if ($walletCredit->isZero()) {
            throw DepositException::message(__('This deposit is too small to convert into your wallet currency.'));
        }

        return new DepositQuote(
            $gateway, $currency, $decimals, (string) $value, (string) $fee,
            (string) $value->plus($fee), $this->catalog->processingTime($gateway),
            $walletCurrency, (string) $walletCredit, $rate, $fxProviderId, $rateObservedAt,
        );
    }
}