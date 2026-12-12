<?php

namespace App\Services\Withdrawals;

use App\Enums\WalletAccountType;
use App\Models\CurrencySetting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use App\Support\Withdrawals\WithdrawalPresenter;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Everything the withdrawal page needs, in one browser-safe shape. Never includes keys, config or account numbers. */
final class WithdrawalOptions
{
    public function __construct(private readonly WithdrawalCatalog $catalog) {}

    /** @return array{currencies: array<string, array<string, mixed>>, accounts: list<array<string, mixed>>, countries: list<array<string, string>>, banks: array<string, list<array<string, string>>>, channels: list<array<string, string>>} */
    public function forUser(User $user, bool $businessWorkspace = false): array
    {
        $currencies = $this->currencies($user);

        return [
            'currencies' => $currencies,
            'accounts' => $this->accounts($user, $currencies, $businessWorkspace),
            'countries' => $this->countries(),
            'banks' => $this->banks(array_keys($currencies)),
            'channels' => $this->channels(),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private function currencies(User $user): array
    {
        $out = [];
        $settings = CurrencySetting::query()->with('currency')
            ->where('enabled_for_withdrawal', true)->where('in_maintenance', false)
            ->whereHas('currency', fn ($q) => $q->where('is_active', true))->get();

        foreach ($settings as $setting) {
            $code = strtoupper($setting->currency_code);
            $gateway = $this->catalog->gateway($code);

            if (! $gateway) {
                continue;
            }

            $limits = $this->catalog->limits($gateway, $setting);

            if ($limits['min'] === null || $limits['max'] === null) {
                continue;   // fail closed
            }

            try {
                $rule = $this->catalog->feeRule($gateway, $setting);
            } catch (WithdrawalException) {
                continue;
            }

            $decimals = (int) $setting->currency->decimal_places;
            $available = $this->available($user, $code);
            $label = fn (string $v) => MoneyFormatter::format(MoneyMath::normalize($v), $code);
            $all = BigDecimal::min($available, BigDecimal::of($limits['max']))->toScale($decimals, RoundingMode::Down);

            $out[$code] = [
                'code' => $code,
                'symbol' => (string) $setting->currency->symbol,
                'decimals' => $decimals,
                'min' => $limits['min'], 'max' => $limits['max'],
                'min_label' => $label($limits['min']), 'max_label' => $label($limits['max']),
                'available' => (string) $available,
                'available_label' => $label((string) $available),
                'all' => $all->isGreaterThanOrEqualTo($limits['min']) ? (string) $all : null,
                'fee_percent' => $rule['percent'],
                'fixed_fee_label' => BigDecimal::of($rule['fixed'])->isZero() ? null : $label($rule['fixed']),
                'processing_time' => is_string($t = data_get($gateway->config, 'withdrawal_processing_time')) && $t !== '' ? $t : null,
            ];
        }

        ksort($out);

        return $out;
    }

    /** @param array<string, array<string, mixed>> $currencies @return list<array<string, mixed>> */
    private function accounts(User $user, array $currencies, bool $businessWorkspace): array
    {
        $rows = DB::table('payout_accounts')->where('user_id', $user->getKey())->whereNull('deleted_at')
            ->where('status', '!=', 'removed')->orderByDesc('is_default')->orderBy('id')->get();
        $out = [];
        $routePrefix = $businessWorkspace ? 'seller.payouts.' : 'wallet.withdraw.';

        foreach ($rows as $a) {
            $currency = strtoupper((string) $a->currency_code);
            $cooling = $a->cooling_off_until !== null && Carbon::parse($a->cooling_off_until)->isFuture();
            $reason = match (true) {
                in_array($a->status, ['unverified', 'verification_pending'], true) => __('We are verifying this account. You can withdraw to it once it is verified.'),
                $a->status !== 'verified' => __('This account cannot be used for withdrawals.'),
                $cooling => __('For your security, available from :t.', ['t' => Carbon::parse($a->cooling_off_until)->translatedFormat('j M Y, H:i')]),
                ! isset($currencies[$currency]) => __('Withdrawals in :c are not available right now.', ['c' => $currency]),
                default => null,
            };

            $out[] = [
                'id' => (int) $a->id,
                'channel' => $a->channel,
                'channel_label' => $a->channel === 'bank' ? __('Bank account') : __('Mobile money'),
                'currency' => $currency,
                'masked' => (string) $a->masked_display,
                'holder' => (string) $a->account_holder_name,
                'status' => (string) $a->status,
                'status_label' => WithdrawalPresenter::accountLabel((string) $a->status),
                'status_tone' => WithdrawalPresenter::accountTone((string) $a->status),
                'is_default' => (bool) $a->is_default,
                'usable' => $reason === null,
                'reason' => $reason,
                'urls' => [
                    'default' => route($routePrefix.'accounts.default', ['account' => $a->id]),
                    'remove' => route($routePrefix.'accounts.remove', ['account' => $a->id]),
                ],
            ];
        }

        return $out;
    }

    /** @return list<array<string, string>> */
    private function countries(): array
    {
        $rows = DB::table('countries')->where('is_active', true)->where('allow_withdrawals', true)->orderBy('name')->get(['iso2', 'name']);

        if ($rows->isEmpty()) {
            $code = strtoupper((string) setting('site.default_country', 'NG'));

            return [['code' => $code, 'name' => $code]];
        }

        return $rows->map(fn ($c) => ['code' => strtoupper((string) $c->iso2), 'name' => (string) $c->name])->all();
    }

    /** @param list<string> $codes @return array<string, list<array<string, string>>> from gateway config "banks" only. Nothing is invented. */
    private function banks(array $codes): array
    {
        $out = [];

        foreach ($codes as $code) {
            $gateway = $this->catalog->gateway($code);

            foreach ((array) data_get($gateway?->config, 'banks', []) as $country => $list) {
                foreach ((array) $list as $bank) {
                    $name = trim((string) data_get($bank, 'name', ''));
                    $bankCode = strtoupper(trim((string) data_get($bank, 'code', '')));

                    if ($name !== '' && mb_strlen($name) <= 80 && preg_match('/^[A-Z0-9-]{1,20}$/', $bankCode) === 1) {
                        $out[strtoupper((string) $country)][$bankCode] = ['name' => $name, 'code' => $bankCode];
                    }
                }
            }
        }

        return array_map(fn (array $list) => array_values($list), $out);
    }

    /** @return list<array<string, string>> */
    private function channels(): array
    {
        $labels = ['bank' => __('Bank account'), 'mobile_money' => __('Mobile money')];

        return collect((array) config('withdrawals.channels', ['bank']))
            ->filter(fn ($c) => isset($labels[$c]))
            ->map(fn ($c) => ['value' => $c, 'label' => $labels[$c]])->values()->all();
    }

    private function available(User $user, string $currency): BigDecimal
    {
        $balance = WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())->where('owner_id', $user->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)->where('currency_code', $currency)
            ->value('ledger_balance');

        return BigDecimal::of(MoneyMath::normalize((string) ($balance ?? '0')));
    }
}
