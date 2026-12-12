<?php

namespace App\Services\Deposits;

use App\Models\Deposit;
use App\Models\FxQuote;
use App\Models\User;
use Illuminate\Support\Str;

final class DepositFxQuoteService
{
    public function create(User $user, DepositQuote $quote): FxQuote
    {
        return FxQuote::query()->create([
            'quote_uuid' => (string) Str::uuid(),
            'user_id' => $user->getKey(),
            'base_currency' => $quote->walletCurrency,
            'quote_currency' => $quote->currency,
            'base_amount' => $quote->walletCredit,
            'quote_amount' => $quote->amount,
            'rate' => $quote->rate,
            'rate_convention' => 'quote_per_base',
            'fx_provider_id' => $quote->fxProviderId,
            'markup_percent' => '0',
            'fee_amount' => '0',
            'rate_observed_at' => $quote->rateObservedAt,
            'expires_at' => now()->addSeconds(max(30, (int) setting('fx.quote_ttl_seconds', 300))),
            'status' => 'active',
            'purpose' => 'deposit',
        ]);
    }

    public function resolve(User $user, string $quoteUuid): FxQuote
    {
        $quote = FxQuote::query()
            ->where('quote_uuid', $quoteUuid)
            ->where('user_id', $user->getKey())
            ->where('purpose', 'deposit')
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->first();

        if ($quote === null) {
            throw DepositException::message(__('Your exchange quote has expired. Review the amount and try again.'));
        }

        return $quote;
    }

    public function consume(FxQuote $quote, Deposit $deposit): void
    {
        $quote->forceFill([
            'status' => 'consumed',
            'consumed_at' => now(),
            'quotable_type' => $deposit->getMorphClass(),
            'quotable_id' => $deposit->getKey(),
        ])->save();
    }
}
