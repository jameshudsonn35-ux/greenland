<?php

namespace App\Services\Wallet;

use App\Enums\WalletAccountType;
use App\Models\Currency;
use App\Models\SellerBalance;
use App\Models\User;
use App\Models\WalletAccount;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Brick\Money\Currency as BrickCurrency;
use Brick\Money\CurrencyDisplay;
use Brick\Money\Money;
use Illuminate\Support\Collection;

final class WalletSummaryBuilder
{
    /**
     * @return array{
     *     workspace: string,
     *     currency: string,
     *     available: string,
     *     held: string,
     *     pending: string,
     *     held_positive: bool,
     *     pending_positive: bool,
     *     has_details: bool,
     *     other_wallets: list<array{currency: string, symbol: string, available: string}>
     * }
     */
    public function build(User $user, string $workspace): array
    {
        $workspace = $workspace === 'business' && $user->is_seller
            ? 'business'
            : 'personal';

        return $workspace === 'business'
            ? $this->businessSummary($user)
            : $this->personalSummary($user);
    }

    /**
     * @return array{
     *     workspace: string,
     *     currency: string,
     *     available: string,
     *     held: string,
     *     pending: string,
     *     held_positive: bool,
     *     pending_positive: bool,
     *     has_details: bool,
     *     other_wallets: list<array{currency: string, symbol: string, available: string}>
     * }
     */
    private function businessSummary(User $user): array
    {
        $balances = SellerBalance::query()
            ->where('user_id', $user->getKey())
            ->orderBy('currency_code')
            ->get(['currency_code', 'available_amount', 'pending_amount', 'reserved_amount']);

        $preferredCurrency = $this->defaultCurrencyCode($user);
        $balance = $balances->firstWhere('currency_code', $preferredCurrency) ?? $balances->first();
        $currencyCode = (string) ($balance?->currency_code ?: $preferredCurrency);
        $currencies = $this->currencies($balances->pluck('currency_code')->push($currencyCode)->unique()->all());
        $currency = $currencies->get($currencyCode);
        $available = (string) ($balance?->available_amount ?? '0');
        $held = (string) ($balance?->reserved_amount ?? '0');
        $pending = (string) ($balance?->pending_amount ?? '0');
        $otherWallets = $balances
            ->filter(fn (SellerBalance $sellerBalance): bool => $sellerBalance->currency_code !== $currencyCode)
            ->map(fn (SellerBalance $sellerBalance): array => [
                'currency' => (string) $sellerBalance->currency_code,
                'symbol' => (string) ($currencies->get($sellerBalance->currency_code)?->symbol ?: $this->currencySymbol($sellerBalance->currency_code)),
                'available' => $this->formatAmount(
                    (string) $sellerBalance->available_amount,
                    (string) $sellerBalance->currency_code,
                    $currencies->get($sellerBalance->currency_code),
                ),
            ])
            ->values()
            ->all();

        return [
            'workspace' => 'business',
            'currency' => $currencyCode,
            'available' => $this->formatAmount($available, $currencyCode, $currency),
            'held' => $this->formatAmount($held, $currencyCode, $currency),
            'pending' => $this->formatAmount($pending, $currencyCode, $currency),
            'held_positive' => $this->isPositive($held),
            'pending_positive' => $this->isPositive($pending),
            'has_details' => $this->isPositive($held) || $this->isPositive($pending) || $otherWallets !== [],
            'other_wallets' => $otherWallets,
        ];
    }

    /**
     * @return array{
     *     workspace: string,
     *     currency: string,
     *     available: string,
     *     held: string,
     *     pending: string,
     *     held_positive: bool,
     *     pending_positive: bool,
     *     has_details: bool,
     *     other_wallets: list<array{currency: string, symbol: string, available: string}>
     * }
     */
    private function personalSummary(User $user): array
    {
        $accounts = WalletAccount::query()
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->getKey())
            ->whereIn('type', [
                WalletAccountType::UserAvailable->value,
                WalletAccountType::UserPending->value,
                WalletAccountType::UserReserved->value,
            ])
            ->orderBy('currency_code')
            ->get(['id', 'type', 'currency_code', 'ledger_balance']);

        $preferredCurrency = $this->defaultCurrencyCode($user);
        $availableAccount = $accounts->first(
            fn (WalletAccount $account): bool => $account->type === WalletAccountType::UserAvailable->value
                && $account->currency_code === $preferredCurrency,
        ) ?? $accounts->first(
            fn (WalletAccount $account): bool => $account->type === WalletAccountType::UserAvailable->value,
        );
        $currencyCode = (string) ($availableAccount?->currency_code ?? $accounts->first()?->currency_code ?? $preferredCurrency);
        $currencies = $this->currencies($accounts->pluck('currency_code')->push($currencyCode)->unique()->all());
        $currency = $currencies->get($currencyCode);

        $amountFor = fn (string $type): string => (string) (
            $accounts->first(
                fn (WalletAccount $account): bool => $account->type === $type
                    && $account->currency_code === $currencyCode,
            )?->ledger_balance ?? '0'
        );

        $held = $amountFor(WalletAccountType::UserReserved->value);
        $pending = $amountFor(WalletAccountType::UserPending->value);
        $otherWallets = $accounts
            ->filter(fn (WalletAccount $account): bool => $account->type === WalletAccountType::UserAvailable->value
                && $account->currency_code !== $currencyCode)
            ->map(fn (WalletAccount $account): array => [
                'currency' => (string) $account->currency_code,
                'symbol' => (string) ($currencies->get($account->currency_code)?->symbol ?: $this->currencySymbol($account->currency_code)),
                'available' => $this->formatAmount(
                    (string) $account->ledger_balance,
                    (string) $account->currency_code,
                    $currencies->get($account->currency_code),
                ),
            ])
            ->values()
            ->all();

        return [
            'workspace' => 'personal',
            'currency' => $currencyCode,
            'available' => $this->formatAmount((string) ($availableAccount?->ledger_balance ?? '0'), $currencyCode, $currency),
            'held' => $this->formatAmount($held, $currencyCode, $currency),
            'pending' => $this->formatAmount($pending, $currencyCode, $currency),
            'held_positive' => $this->isPositive($held),
            'pending_positive' => $this->isPositive($pending),
            'has_details' => $this->isPositive($held) || $this->isPositive($pending) || $otherWallets !== [],
            'other_wallets' => $otherWallets,
        ];
    }

    private function defaultCurrencyCode(User $user): string
    {
        return (string) ($user->display_currency ?: setting('currency.default_display', 'USD'));
    }

    /**
     * @param  list<string>  $currencyCodes
     * @return Collection<string, Currency>
     */
    private function currencies(array $currencyCodes): Collection
    {
        return Currency::query()
            ->whereIn('code', array_values(array_unique($currencyCodes)))
            ->get(['code', 'name', 'symbol', 'decimal_places'])
            ->keyBy('code');
    }

    private function formatAmount(string $amount, string $currencyCode, ?Currency $currency): string
    {
        $fractionDigits = max(0, (int) ($currency?->decimal_places ?? 2));
        $currencyName = (string) ($currency?->name ?: $currencyCode);
        $brickCurrency = new BrickCurrency($currencyCode, null, $currencyName, $fractionDigits);
        $money = Money::of($amount, $brickCurrency, roundingMode: RoundingMode::HalfUp);
        $formattedAmount = $money->formatToLocale(str_replace('-', '_', app()->getLocale()), CurrencyDisplay::None);
        $symbol = trim((string) ($currency?->symbol ?: $this->currencySymbol($currencyCode)));

        return $symbol.(mb_strlen($symbol) > 1 ? ' ' : '').$formattedAmount;
    }

    private function currencySymbol(string $currencyCode): string
    {
        return match (strtoupper($currencyCode)) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'NGN' => '₦',
            'JPY' => '¥',
            'CAD' => 'C$',
            'AUD' => 'A$',
            default => $currencyCode,
        };
    }

    private function isPositive(string $amount): bool
    {
        return BigDecimal::of($amount)->isPositive();
    }
}
