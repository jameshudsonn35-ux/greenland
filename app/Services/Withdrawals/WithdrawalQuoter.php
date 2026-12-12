<?php

namespace App\Services\Withdrawals;

use App\Enums\WalletAccountType;
use App\Models\User;
use App\Models\WalletAccount;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Exact decimal maths. The fee is taken FROM the requested amount, rounded UP to the currency's smallest unit. */
final class WithdrawalQuoter
{
    public function __construct(private readonly WithdrawalCatalog $catalog) {}

    /** @throws WithdrawalException */
    public function quote(User $user, int $accountId, string $amount): WithdrawalQuote
    {
        $account = $this->account($user, $accountId);
        $currency = strtoupper((string) $account->currency_code);
        $setting = $this->catalog->setting($currency) ?? throw WithdrawalException::unavailable();
        $gateway = $this->catalog->gateway($currency) ?? throw WithdrawalException::unavailable();

        $country = strtoupper((string) $account->country_code);
        $blocked = array_map('strtoupper', array_filter((array) $gateway->blocked_countries, 'is_string'));
        $allowed = array_map('strtoupper', array_filter((array) $gateway->allowed_countries, 'is_string'));

        if (in_array($country, $blocked, true) || ($allowed !== [] && ! in_array($country, $allowed, true))) {
            throw WithdrawalException::unavailable();
        }

        $amount = trim($amount);
        $decimals = (int) $setting->currency->decimal_places;

        if (preg_match('/^\d{1,12}(\.\d{1,8})?$/', $amount) !== 1) {
            throw WithdrawalException::message(__('Enter a valid amount.'));
        }

        $value = BigDecimal::of($amount);
        $decimalPosition = strpos($amount, '.');
        $scale = $decimalPosition === false ? 0 : strlen(rtrim(substr($amount, $decimalPosition + 1), '0'));

        if ($scale > $decimals) {
            throw WithdrawalException::message(__('Use at most :n decimal places for :c.', ['n' => $decimals, 'c' => $currency]));
        }

        $value = $value->toScale($decimals);

        if ($value->isZero()) {
            throw WithdrawalException::message(__('Enter an amount greater than zero.'));
        }

        $limits = $this->catalog->limits($gateway, $setting);

        if ($limits['min'] === null || $limits['max'] === null) {
            throw WithdrawalException::unavailable();   // fail closed
        }

        if ($value->isLessThan($limits['min'])) {
            throw WithdrawalException::message(__('The minimum withdrawal is :a.', ['a' => MoneyFormatter::format(MoneyMath::normalize($limits['min']), $currency)]));
        }

        if ($value->isGreaterThan($limits['max'])) {
            throw WithdrawalException::message(__('The maximum withdrawal is :a.', ['a' => MoneyFormatter::format(MoneyMath::normalize($limits['max']), $currency)]));
        }

        $rule = $this->catalog->feeRule($gateway, $setting);
        $fee = $value->multipliedBy($rule['percent'])->dividedBy(100, $decimals, RoundingMode::Up)
            ->plus($rule['fixed'])->toScale($decimals, RoundingMode::Up);

        if ($rule['cap'] !== null && $fee->isGreaterThan($rule['cap'])) {
            $fee = BigDecimal::of($rule['cap'])->toScale($decimals, RoundingMode::Up);
        }

        $net = $value->minus($fee);

        if (! $net->isPositive()) {
            throw WithdrawalException::message(__('The amount is too small to cover the withdrawal fee.'));
        }

        $available = $this->available($user, $currency);

        if ($value->isGreaterThan($available)) {
            throw WithdrawalException::message($this->hasOtherCurrency($user, $currency)
                ? __('You do not have enough :c in your wallet. Withdrawals are paid in the currency of the payout account, and converting between currencies is not available yet.', ['c' => $currency])
                : __('You do not have enough available balance for this withdrawal.'));
        }

        return new WithdrawalQuote(
            $gateway, $account, $currency, $decimals, (string) $value, (string) $fee, (string) $net,
            (string) $available, $this->catalog->usdValue((string) $value, $currency),
        );
    }

    /** @throws WithdrawalException */
    public function account(User $user, int $accountId): object
    {
        $account = DB::table('payout_accounts')->where('id', $accountId)->where('user_id', $user->getKey())->whereNull('deleted_at')->first();

        if (! $account || in_array($account->status, ['removed', 'disabled', 'rejected', 'suspended'], true)) {
            throw WithdrawalException::message(__('That payout account is not available.'));
        }

        if ($account->status !== 'verified') {
            throw WithdrawalException::message(__('This payout account is waiting for verification. You can withdraw to it once it is verified.'));
        }

        if ($account->cooling_off_until !== null && Carbon::parse($account->cooling_off_until)->isFuture()) {
            throw WithdrawalException::message(__('For your security, a new payout account can be used after :t.', ['t' => Carbon::parse($account->cooling_off_until)->translatedFormat('j M Y, H:i')]));
        }

        return $account;
    }

    private function available(User $user, string $currency): BigDecimal
    {
        $balance = WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())->where('owner_id', $user->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)->where('currency_code', $currency)
            ->value('ledger_balance');

        return BigDecimal::of(MoneyMath::normalize((string) ($balance ?? '0')));
    }

    private function hasOtherCurrency(User $user, string $currency): bool
    {
        return WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())->where('owner_id', $user->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)->where('currency_code', '!=', $currency)
            ->where('ledger_balance', '>', 0)->exists();
    }
}