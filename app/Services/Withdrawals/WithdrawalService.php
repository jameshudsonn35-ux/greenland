<?php

namespace App\Services\Withdrawals;

use App\Models\User;
use App\Notifications\WithdrawalNotification;
use App\Services\Wallet\InsufficientWalletBalanceException;
use App\Support\Marketplace\JsonColumn;
use Brick\Math\BigDecimal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

final class WithdrawalService
{
    private const OPEN = ['requested', 'reserved', 'pending_review', 'approved', 'queued', 'submitted', 'pending_provider', 'reconciliation_required'];

    private const DONE = ['rejected', 'canceled', 'failed', 'reversed'];

    public function __construct(
        private readonly WithdrawalCatalog $catalog,
        private readonly WithdrawalQuoter $quoter,
        private readonly WithdrawalLedger $ledger,
    ) {}

    /** @throws WithdrawalException */
    public function request(User $user, int $accountId, string $amount, string $password, string $clientKey, ?string $ip): object
    {
        if (! $this->catalog->open()) {
            throw WithdrawalException::message(__('Withdrawals are not available right now.'));
        }

        if (setting_bool('auth.email_verification_required', true) && method_exists($user, 'hasVerifiedEmail') && ! $user->hasVerifiedEmail()) {
            throw WithdrawalException::message(__('Verify your email address before withdrawing.'));
        }

        app(StepUpPassword::class)->check($user, $password);

        if (preg_match('/^[A-Za-z0-9-]{16,64}$/', $clientKey) !== 1) {
            throw WithdrawalException::message(__('Something went wrong. Refresh the page and try again.'));
        }

        $key = 'wd-'.$user->getKey().'-'.$clientKey;

        if ($existing = DB::table('withdrawals')->where('idempotency_key', $key)->first()) {
            return $this->sameRequest($existing, $accountId, $amount);
        }

        $this->throttle($user, $ip);
        $this->assertCapacity($user);

        $quote = $this->quoter->quote($user, $accountId, $amount);
        $assessment = $this->assess($user, $quote);
        $uuid = (string) Str::uuid();
        $account = $quote->account;

        try {
            $id = DB::transaction(function () use ($user, $quote, $assessment, $uuid, $key, $accountId, $account): int {
                $locked = DB::table('payout_accounts')->where('id', $accountId)->where('user_id', $user->getKey())->whereNull('deleted_at')->lockForUpdate()->first();

                if (! $locked || $locked->status !== 'verified' || $locked->fingerprint !== $account->fingerprint) {
                    throw WithdrawalException::message(__('That payout account changed. Please review it and try again.'));
                }

                $id = (int) DB::table('withdrawals')->insertGetId([
                    'uuid' => $uuid, 'user_id' => $user->getKey(), 'payout_account_id' => $accountId, 'currency_code' => $quote->currency,
                    'requested_amount' => $quote->amount, 'fee_amount' => $quote->fee, 'net_amount' => $quote->net,
                    'status' => 'requested', 'risk_state' => $assessment['risk_state'], 'review_reason' => $assessment['reasons'] === [] ? null : implode(',', $assessment['reasons']),
                    'provider_id' => $quote->gateway->provider_id, 'payment_gateway_id' => $quote->gateway->getKey(),
                    'idempotency_key' => $key,
                    'destination_snapshot' => json_encode([
                        'channel' => $locked->channel, 'country_code' => $locked->country_code, 'currency_code' => $locked->currency_code,
                        'masked_display' => $locked->masked_display, 'account_holder_name' => $locked->account_holder_name, 'fingerprint' => $locked->fingerprint,
                        'policy' => ['dual' => $assessment['dual'], 'usd_value' => $quote->usdValue, 'reasons' => $assessment['reasons']],
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                $row = DB::table('withdrawals')->where('id', $id)->first();
                $tx = $this->ledger->reserve($row, $user);

                DB::table('withdrawals')->where('id', $id)->update(['status' => $assessment['status'], 'reserve_transaction_id' => $tx->getKey(), 'updated_at' => now()]);

                return $id;
            }, 3);
        } catch (InsufficientWalletBalanceException) {
            throw WithdrawalException::message(__('You do not have enough available balance for this withdrawal.'));
        } catch (QueryException $e) {
            $existing = DB::table('withdrawals')->where('idempotency_key', $key)->first();

            if ($existing === null) {
                throw $e;
            }

            return $this->sameRequest($existing, $accountId, $amount);   // a concurrent double click
        }

        $row = DB::table('withdrawals')->where('id', $id)->first();
        $this->notify($user, WithdrawalNotification::forWithdrawal($assessment['status'] === 'queued' ? 'requested' : 'review', $row));

        return $row;
    }

    /** The user may cancel only while staff have not approved it. */
    public function cancel(User $user, string $uuid): object
    {
        DB::transaction(function () use ($user, $uuid): void {
            $w = DB::table('withdrawals')->where('uuid', $uuid)->where('user_id', $user->getKey())->lockForUpdate()->first();

            if (! $w) {
                throw WithdrawalException::message(__('Withdrawal not found.'));
            }

            if ($w->status !== 'pending_review') {
                throw WithdrawalException::message(__('This withdrawal can no longer be canceled.'));
            }

            $this->ledger->release($w, $user, 'canceled_by_user');
            DB::table('withdrawals')->where('id', $w->id)->update(['status' => 'canceled', 'updated_at' => now()]);
        }, 3);

        $row = DB::table('withdrawals')->where('uuid', $uuid)->first();
        $this->notify($user, WithdrawalNotification::forWithdrawal('canceled', $row));

        return $row;
    }

    /** @return array{status: string, risk_state: string, reasons: list<string>, dual: bool}
     * @throws WithdrawalException */
    private function assess(User $user, WithdrawalQuote $quote): array
    {
        $reasons = [];
        $dual = false;
        $usd = $quote->usdValue;

        if (! setting_bool('withdrawals.auto_approve_enabled', false)) {
            $reasons[] = 'manual_review';
        }

        if ($usd === null) {
            $reasons[] = 'rate_unavailable';
        } else {
            $value = BigDecimal::of($usd);

            if ($value->isGreaterThanOrEqualTo((string) setting('withdrawals.manual_review_threshold_usd', '1000'))) {
                $reasons[] = 'large_amount';
            }

            $dual = $value->isGreaterThanOrEqualTo((string) setting('withdrawals.dual_approval_threshold_usd', '5000'));

            if ($dual) {
                $reasons[] = 'dual_approval';
            }

            $this->assertDailyCap($user, $value);
        }

        if ($quote->account->last_used_at === null) {
            $reasons[] = 'first_payout_to_account';
        }

        $recent = BigDecimal::of((string) DB::table('deposits')->where('user_id', $user->getKey())->where('currency_code', $quote->currency)
            ->where('status', 'confirmed')->where('updated_at', '>', now()->subHours(max(1, (int) config('withdrawals.review.recent_deposit_hours', 24))))
            ->sum('requested_amount'));

        if ($recent->isPositive() && BigDecimal::of($quote->amount)->isGreaterThan(BigDecimal::of($quote->available)->minus($recent))) {
            $reasons[] = 'recent_deposit';
        }

        return [
            'status' => $reasons === [] ? 'queued' : 'pending_review',
            'risk_state' => $reasons === [] ? 'none' : 'review',
            'reasons' => array_values(array_unique($reasons)),
            'dual' => $dual,
        ];
    }

    private function assertDailyCap(User $user, BigDecimal $usd): void
    {
        $cap = (string) setting('withdrawals.daily_limit_usd', '5000');

        if (! is_numeric($cap) || (float) $cap <= 0) {
            return;
        }

        $used = DB::table('withdrawals')->where('user_id', $user->getKey())->where('created_at', '>', now()->subDay())
            ->whereNotIn('status', self::DONE)->pluck('destination_snapshot')
            ->reduce(function (BigDecimal $carry, $snapshot) {
                $v = data_get(JsonColumn::decode($snapshot), 'policy.usd_value');

                return is_numeric($v) ? $carry->plus((string) $v) : $carry;
            }, BigDecimal::zero());

        if ($used->plus($usd)->isGreaterThan($cap)) {
            throw WithdrawalException::message(__('This would pass your daily withdrawal limit. Please try a smaller amount or try again later.'));
        }
    }

    private function sameRequest(object $existing, int $accountId, string $amount): object
    {
        $same = (int) $existing->payout_account_id === $accountId
            && preg_match('/^\d{1,12}(\.\d{1,8})?$/', trim($amount)) === 1
            && BigDecimal::of((string) $existing->requested_amount)->isEqualTo(BigDecimal::of(trim($amount)));

        if (! $same) {
            throw WithdrawalException::message(__('That request was already used. Refresh the page and try again.'));
        }

        return $existing;
    }

    private function throttle(User $user, ?string $ip): void
    {
        $max = max(1, (int) config('withdrawals.limits.requests_per_minute', 3));

        foreach (["withdraw:user:{$user->getKey()}", 'withdraw:ip:'.($ip ?? 'unknown')] as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw WithdrawalException::message(__('Too many attempts. Please wait :s seconds.', ['s' => RateLimiter::availableIn($key)]));
            }

            RateLimiter::hit($key, 60);
        }
    }

    private function assertCapacity(User $user): void
    {
        if (DB::table('withdrawals')->where('user_id', $user->getKey())->whereIn('status', self::OPEN)->count() >= max(1, (int) config('withdrawals.limits.max_open', 3))) {
            throw WithdrawalException::message(__('You have several withdrawals in progress. Please wait for them to finish before requesting another.'));
        }
    }

    private function notify(User $user, WithdrawalNotification $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $e) {
            report($e);
        }
    }
}