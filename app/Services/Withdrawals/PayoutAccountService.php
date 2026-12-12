<?php

namespace App\Services\Withdrawals;

use App\Models\CurrencySetting;
use App\Models\User;
use App\Notifications\WithdrawalNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/** Payout destinations. The full account number is encrypted at rest and never leaves this service except to a payout adapter. */
final class PayoutAccountService
{
    private const OPEN_WITHDRAWALS = ['requested', 'reserved', 'pending_review', 'approved', 'queued', 'submitted', 'pending_provider', 'reconciliation_required'];

    /** @param array<string, mixed> $input
     * @throws WithdrawalException */
    public function add(User $user, array $input, string $password, ?string $ip, ?string $userAgent): int
    {
        $this->stepUp($user, $password);
        $this->throttle($user);
        $d = $this->validated($input);

        if (! CurrencySetting::query()->where('currency_code', $d['currency_code'])->where('enabled_for_withdrawal', true)->exists()) {
            throw WithdrawalException::message(__('Withdrawals in :c are not available yet.', ['c' => $d['currency_code']]));
        }

        $live = DB::table('payout_accounts')->where('user_id', $user->getKey())->whereNull('deleted_at')->whereNotIn('status', ['removed', 'disabled', 'rejected']);

        if ((clone $live)->count() >= max(1, (int) setting('payouts.max_accounts_per_user', 5))) {
            throw WithdrawalException::message(__('You have reached the maximum number of payout accounts. Remove one first.'));
        }

        $fingerprint = hash_hmac('sha256', implode('|', [$d['channel'], $d['country_code'], $d['currency_code'], $d['bank_code'], $d['account_number']]), (string) config('app.key'));

        if ((clone $live)->where('fingerprint', $fingerprint)->exists()) {
            throw WithdrawalException::message(__('You have already added this payout account.'));
        }

        $values = [
            'user_id' => $user->getKey(), 'channel' => $d['channel'], 'country_code' => $d['country_code'], 'currency_code' => $d['currency_code'],
            'account_type' => $d['channel'] === 'bank' ? 'bank_account' : 'mobile_wallet',
            'destination_ciphertext' => Crypt::encryptString(json_encode([
                'bank_name' => $d['bank_name'], 'bank_code' => $d['bank_code'],
                'account_number' => $d['account_number'], 'account_holder_name' => $d['account_holder_name'],
            ], JSON_THROW_ON_ERROR)),
            'masked_display' => Str::limit($d['bank_name'], 30, '').' ****'.substr($d['account_number'], -4),
            'fingerprint' => $fingerprint, 'account_holder_name' => $d['account_holder_name'],
            'status' => 'unverified',
            'is_default' => ! (clone $live)->exists(),
            'cooling_off_until' => now()->addHours(max(0, (int) setting('withdrawals.new_account_cooling_off_hours', 24))),
            'created_at' => now(), 'updated_at' => now(),
        ] + $this->mediaDefault();

        $id = (int) DB::table('payout_accounts')->insertGetId($values);
        $this->audit($id, $user->getKey(), 'user', $user->getKey(), 'added', $ip, $userAgent, [
            'masked' => $values['masked_display'], 'currency' => $d['currency_code'], 'name_matches_profile' => $this->nameMatches((string) $user->name, $d['account_holder_name']),
        ]);
        $this->notify($user, WithdrawalNotification::account('account_added', $values['masked_display']));

        return $id;
    }

    /** @throws WithdrawalException */
    public function setDefault(User $user, int $id, ?string $ip): void
    {
        DB::transaction(function () use ($user, $id, $ip): void {
            $a = DB::table('payout_accounts')->where('id', $id)->where('user_id', $user->getKey())->whereNull('deleted_at')->lockForUpdate()->first();

            if (! $a || in_array($a->status, ['removed', 'disabled', 'rejected', 'suspended'], true)) {
                throw WithdrawalException::message(__('That payout account is not available.'));
            }

            DB::table('payout_accounts')->where('user_id', $user->getKey())->update(['is_default' => false]);
            DB::table('payout_accounts')->where('id', $id)->update(['is_default' => true, 'updated_at' => now()]);
            $this->audit($id, $user->getKey(), 'user', $user->getKey(), 'default_set', $ip, null, ['masked' => $a->masked_display]);
        });
    }

    /** @throws WithdrawalException */
    public function remove(User $user, int $id, string $password, ?string $ip, ?string $userAgent): void
    {
        $this->stepUp($user, $password);
        $masked = null;

        DB::transaction(function () use ($user, $id, $ip, $userAgent, &$masked): void {
            $a = DB::table('payout_accounts')->where('id', $id)->where('user_id', $user->getKey())->whereNull('deleted_at')->lockForUpdate()->first();

            if (! $a || $a->status === 'removed') {
                throw WithdrawalException::message(__('That payout account is not available.'));
            }

            if (DB::table('withdrawals')->where('payout_account_id', $id)->whereIn('status', self::OPEN_WITHDRAWALS)->exists()) {
                throw WithdrawalException::message(__('This account has a withdrawal in progress. You can remove it when that finishes.'));
            }

            DB::table('payout_accounts')->where('id', $id)->update([
                'status' => 'removed', 'is_default' => false, 'disabled_at' => now(), 'deleted_at' => now(), 'updated_at' => now(),
            ]);

            if ($a->is_default && ($next = DB::table('payout_accounts')->where('user_id', $user->getKey())->whereNull('deleted_at')->whereNotIn('status', ['removed', 'disabled', 'rejected'])->orderBy('id')->first())) {
                DB::table('payout_accounts')->where('id', $next->id)->update(['is_default' => true]);
            }

            $masked = (string) $a->masked_display;
            $this->audit($id, $user->getKey(), 'user', $user->getKey(), 'removed', $ip, $userAgent, ['masked' => $masked]);
        });

        $this->notify($user, WithdrawalNotification::account('account_removed', (string) $masked));
    }

    /** Staff verification. Until a gateway can confirm the account holder name, this is a manual step. */
    public function verify(int $id, ?int $adminId, string $note): void
    {
        if (mb_strlen(trim($note)) < 10) {
            throw WithdrawalException::message(__('Give a note of at least 10 characters for the audit log.'));
        }

        DB::transaction(function () use ($id, $adminId, $note): void {
            $a = DB::table('payout_accounts')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();

            if (! $a || ! in_array($a->status, ['unverified', 'verification_pending'], true)) {
                throw WithdrawalException::message(__('That account is not waiting for verification.'));
            }

            DB::table('payout_accounts')->where('id', $id)->update(['status' => 'verified', 'verified_at' => now(), 'updated_at' => now()]);
            $this->audit($id, (int) $a->user_id, $adminId ? 'admin' : 'system', $adminId, 'verified', null, null, ['masked' => $a->masked_display, 'note' => $note]);
        });

        activity('withdrawals')->withProperties(['payout_account_id' => $id, 'admin_id' => $adminId, 'note' => $note])->log('payout_account.verified');
    }

    /** @param array<string, mixed> $input @return array<string, string> */
    private function validated(array $input): array
    {
        $channels = (array) config('withdrawals.channels', ['bank']);
        $v = Validator::make($input, [
            'channel' => ['required', 'string', 'in:'.implode(',', $channels)],
            'country_code' => ['required', 'string', 'size:2', 'alpha'],
            'currency_code' => ['required', 'string', 'size:3', 'alpha'],
            'bank_name' => ['required', 'string', 'min:2', 'max:80'],
            'bank_code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]*$/'],
            'account_number' => ['required', 'string', 'max:40'],
            'account_holder_name' => ['required', 'string', 'regex:'.(string) config('withdrawals.holder_pattern')],
        ], [
            'account_holder_name.regex' => __('Enter the account holder name exactly as it appears at the bank.'),
            'bank_code.regex' => __('The bank code can only contain letters, numbers and dashes.'),
        ]);

        if ($v->fails()) {
            throw WithdrawalException::message((string) $v->errors()->first());
        }

        $d = $v->validated();
        $d['country_code'] = strtoupper($d['country_code']);
        $d['currency_code'] = strtoupper($d['currency_code']);
        $d['bank_name'] = trim(strip_tags($d['bank_name']));
        $d['bank_code'] = strtoupper(trim((string) ($d['bank_code'] ?? '')));
        $d['account_holder_name'] = trim(preg_replace('/\s+/', ' ', $d['account_holder_name']));
        $number = strtoupper((string) preg_replace('/[\s-]+/', '', $d['account_number']));

        if ($d['channel'] === 'bank') {
            $pattern = (string) (config('withdrawals.account_number_patterns.'.$d['country_code']) ?? config('withdrawals.account_number_patterns.default'));

            if ($d['bank_code'] === '' || preg_match($pattern, $number) !== 1) {
                throw WithdrawalException::message(__('Check the bank and account number. They do not look right for :c.', ['c' => $d['country_code']]));
            }
        } elseif (preg_match((string) config('withdrawals.phone_pattern'), $number) !== 1) {
            throw WithdrawalException::message(__('Enter a valid mobile money phone number with country code.'));
        }

        $d['account_number'] = $number;

        return $d;
    }

    private function stepUp(User $user, string $password): void
    {
        if (setting_bool('security.step_up_required_for_payout_changes', true)) {
            app(StepUpPassword::class)->check($user, $password);
        }
    }

    private function throttle(User $user): void
    {
        $key = 'payout-account:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, max(1, (int) config('withdrawals.limits.account_changes_per_hour', 5)))) {
            throw WithdrawalException::message(__('Too many payout account changes. Please try again later.'));
        }

        RateLimiter::hit($key, 3600);
    }

    private function nameMatches(string $profileName, string $holder): bool
    {
        $tokens = fn (string $s) => array_filter(preg_split('/[^\p{L}]+/u', mb_strtolower($s)) ?: []);
        $profile = $tokens($profileName);

        return $profile !== [] && array_diff($profile, $tokens($holder)) === [];
    }

    /** @return array<string, string> only when the display columns need a value and have no default */
    private function mediaDefault(): array
    {
        try {
            $column = collect(Schema::getColumns('payout_accounts'))->firstWhere('name', 'media_type');
        } catch (Throwable) {
            return [];
        }

        return $column && ! $column['nullable'] && $column['default'] === null ? ['media_type' => 'none'] : [];
    }

    /** @param array<string, mixed> $summary */
    private function audit(int $accountId, ?int $userId, string $actorType, ?int $actorId, string $action, ?string $ip, ?string $userAgent, array $summary): void
    {
        DB::table('payout_account_audits')->insert([
            'payout_account_id' => $accountId, 'user_id' => $userId, 'actor_type' => $actorType, 'actor_id' => $actorId, 'action' => $action,
            'ip_address' => $ip, 'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            'summary' => json_encode($summary, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }

    private function notify(User $user, WithdrawalNotification $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $e) {
            report($e);   // a notification problem must never undo a security change
        }
    }
}