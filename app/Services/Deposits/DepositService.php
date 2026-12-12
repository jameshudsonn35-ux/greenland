<?php

namespace App\Services\Deposits;

use App\Models\Deposit;
use App\Models\FxQuote;
use App\Models\User;
use App\Services\Deposits\Data\InitRequest;
use Brick\Math\BigDecimal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class DepositService
{
    public function __construct(
        private readonly DepositCatalog $catalog,
        private readonly DepositQuoter $quoter,
        private readonly DepositFxQuoteService $fxQuotes,
        private readonly DepositGatewayManager $manager,
    ) {}

    /** @throws DepositException */
    public function start(
        User $user,
        int $gatewayId,
        string $currency,
        string $amount,
        string $clientKey,
        ?string $ip,
        string $fxQuoteUuid,
    ): Deposit
    {
        if (! $this->catalog->open()) {
            throw DepositException::message(__('Deposits are not available right now.'));
        }

        if (setting_bool('auth.email_verification_required', true) && method_exists($user, 'hasVerifiedEmail') && ! $user->hasVerifiedEmail()) {
            throw DepositException::message(__('Verify your email address before adding funds.'));
        }

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $clientKey) !== 1) {
            throw DepositException::message(__('Something went wrong. Refresh the page and try again.'));
        }

        $key = 'dep-'.$user->getKey().'-'.$clientKey;
        $currency = strtoupper(trim($currency));

        if ($existing = Deposit::query()->where('idempotency_key', $key)->first()) {
            return $this->sameRequest($existing, $gatewayId, $currency, $amount);
        }

        $this->throttle($user, $ip);
        $this->assertCapacity($user);

        $fxQuote = $this->fxQuotes->resolve($user, $fxQuoteUuid);
        $quote = $this->quoter->quote($user, $gatewayId, $currency, $amount, $fxQuote);
        $gateway = $quote->gateway;

        try {
            $adapter = $this->manager->adapter($gateway);
            $adapter->assertReady();
        } catch (DepositGatewayException $e) {
            Log::error('deposit: gateway not ready', ['gateway' => $gateway->slug, 'message' => $e->getMessage()]);

            throw DepositException::unavailable();
        }

        try {
            $deposit = DB::transaction(function () use ($fxQuote, $quote, $user, $gateway, $currency, $key, $ip): Deposit {
                $lockedQuote = FxQuote::query()->lockForUpdate()->findOrFail($fxQuote->getKey());

                if ($lockedQuote->status !== 'active' || ! $lockedQuote->expires_at->isFuture()) {
                    throw DepositException::message(__('Your exchange quote has expired. Review the amount and try again.'));
                }

                $deposit = Deposit::query()->forceCreate([
                    'uuid' => (string) Str::uuid(),
                    'user_id' => $user->getKey(),
                    'provider_id' => $gateway->provider_id,
                    'payment_gateway_id' => $gateway->getKey(),
                    'payment_method' => $gateway->type->value,
                    'currency_code' => $currency,
                    'requested_amount' => $quote->amount,
                    'fee_amount' => $quote->fee,
                    'status' => 'created',
                    'provider_reference' => (string) config('deposits.reference_prefix', 'GLD').Str::upper(Str::random(18)),
                    'idempotency_key' => $key,
                    'fx_quote_id' => $lockedQuote->getKey(),
                    'expires_at' => now()->addMinutes(max(5, (int) setting('payments.pending_expiry_minutes', 30))),
                    'metadata' => ['total_charge' => $quote->total, 'driver' => $gateway->driver, 'ip' => $ip],
                ]);

                $this->fxQuotes->consume($lockedQuote, $deposit);

                return $deposit;
            });
        } catch (QueryException $e) {
            $existing = Deposit::query()->where('idempotency_key', $key)->first();

            if ($existing === null) {
                throw $e;
            }

            return $this->sameRequest($existing, $gatewayId, $currency, $amount); // a concurrent double click
        }

        $minor = (string) BigDecimal::of($quote->total)->multipliedBy(BigDecimal::of(10)->power($quote->decimals))->toScale(0);

        try {
            $result = $adapter->initialize(new InitRequest(
                reference: (string) $deposit->provider_reference,
                amount: $quote->total,
                minor: $minor,
                decimals: $quote->decimals,
                currency: $currency,
                email: (string) $user->email,
                name: (string) $user->name,
                callbackUrl: route('wallet.deposit.show', ['deposit' => $deposit->uuid]),
                description: __('Wallet deposit'),
                depositUuid: (string) $deposit->uuid,
                userId: (int) $user->getKey(),
                countryCode: is_string($user->country_code) ? $user->country_code : null,
            ));
        } catch (DepositGatewayException $e) {
            $this->fail($deposit, $e->kind === DepositGatewayException::REJECTED ? 'init_rejected' : ($e->kind === DepositGatewayException::CONFIG ? 'gateway_config' : 'init_unknown'));
            Log::warning('deposit: could not start', ['deposit' => $deposit->uuid, 'kind' => $e->kind, 'message' => $e->getMessage()]);

            // No checkout link was handed out, so no money can have moved.
            throw DepositException::message(__('We could not start your payment. You have not been charged. Please try again.'));
        }

        $metadata = (array) $deposit->metadata;
        $metadata['checkout_url'] = $result->checkoutUrl;

        if ($result->providerTxId !== null) {
            $metadata['provider_tx_id'] = $result->providerTxId;
        }

        $deposit->forceFill(['status' => 'awaiting_payment', 'metadata' => $metadata])->save();

        return $deposit;
    }

    /** @throws DepositException */
    private function sameRequest(Deposit $existing, int $gatewayId, string $currency, string $amount): Deposit
    {
        $same = (int) $existing->payment_gateway_id === $gatewayId
            && strtoupper((string) $existing->currency_code) === $currency
            && preg_match('/^\d{1,12}(\.\d{1,8})?$/', trim($amount)) === 1
            && BigDecimal::of((string) $existing->requested_amount)->isEqualTo(BigDecimal::of(trim($amount)));

        if (! $same) {
            throw DepositException::message(__('That request was already used. Refresh the page and try again.'));
        }

        return $existing;
    }

    private function throttle(User $user, ?string $ip): void
    {
        $max = max(1, (int) config('deposits.limits.initiations_per_minute', 5));

        foreach (["deposit:user:{$user->getKey()}", 'deposit:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw DepositException::message(__('Too many attempts. Please wait :s seconds.', ['s' => RateLimiter::availableIn($key)]));
            }

            RateLimiter::hit($key, 60);
        }
    }

    private function assertCapacity(User $user): void
    {
        $open = Deposit::query()->where('user_id', $user->getKey())
            ->whereIn('status', ['created', 'awaiting_payment', 'pending_verification'])
            ->where('expires_at', '>', now())->count();

        if ($open >= max(1, (int) config('deposits.limits.max_open', 5))) {
            throw DepositException::message(__('You have several unfinished deposits. Finish or wait for them to expire before starting another.'));
        }
    }

    private function fail(Deposit $deposit, string $code): void
    {
        $deposit->forceFill(['status' => 'failed', 'failure_code' => $code])->save();
    }
}