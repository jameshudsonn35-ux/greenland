<?php

use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\Admin;
use App\Models\PaymentGateway;
use App\Models\Provider;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Services\Withdrawals\PayoutAccountService;
use App\Services\Withdrawals\WithdrawalApprovalService;
use App\Services\Withdrawals\WithdrawalException;
use App\Services\Withdrawals\WithdrawalService;
use Brick\Math\BigDecimal;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function withdrawSetting(string $key, string $value): void
{
    Setting::query()->where('key', $key)->update(['value' => $value]);
    Setting::flush();
}

function withdrawFund(User $user, string $amount): void
{
    DB::transaction(function () use ($user, $amount) {
        $ledger = app(WalletLedgerPostingService::class);
        $account = $ledger->userAccount($user, WalletAccountType::UserAvailable, 'NGN', create: true);
        $clearing = $ledger->systemAccount(WalletAccountType::ProviderClearing, 'NGN');
        $clearing->forceFill(['allow_negative' => true])->save();
        $ledger->post(
            idempotencyKey: 'wd-test-fund-'.$user->getKey(), kind: WalletEntryKind::Deposit, currency: 'NGN', gross: $amount, fee: '0', net: $amount,
            user: $user, reference: $user, description: 'Test funding',
            lines: [
                ['account_id' => (int) $clearing->getKey(), 'debit' => $amount, 'credit' => '0'],
                ['account_id' => (int) $account->getKey(), 'debit' => '0', 'credit' => $amount],
            ],
        );
    });
}

function withdrawBalance(User $user, WalletAccountType $type = WalletAccountType::UserAvailable): BigDecimal
{
    return BigDecimal::of((string) (WalletAccount::query()->where('owner_id', $user->getKey())->where('type', $type->value)->value('ledger_balance') ?? '0'));
}

/** Adds an account through the real service, then marks it verified and past its waiting time. */
function withdrawAccount(User $user, bool $used = true, string $number = '0123456789'): int
{
    $id = app(PayoutAccountService::class)->add($user, [
        'channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058',
        'account_number' => $number, 'account_holder_name' => (string) $user->name,
    ], 'password', '203.0.113.5', 'pest');

    DB::table('payout_accounts')->where('id', $id)->update([
        'status' => 'verified', 'verified_at' => now(), 'cooling_off_until' => null, 'last_used_at' => $used ? now() : null,
    ]);

    return $id;
}

function withdrawAdmins(int $count = 2): array
{
    try {
        return Admin::factory()->count($count)->create()->pluck('id')->map(fn ($i) => (int) $i)->all();
    } catch (Throwable) {
        test()->markTestSkipped('This test needs an AdminFactory.');
    }
}

function withdrawStart(User $user, int $account, string $amount = '5000', ?string $key = null)
{
    return app(WithdrawalService::class)->request($user, $account, $amount, 'password', $key ?? (string) Str::uuid(), '203.0.113.5');
}

beforeEach(function () {
    Notification::fake();
    $this->seed(CurrencySeeder::class);
    $this->seed(SettingSeeder::class);
    $this->seed(PaymentGatewaySeeder::class);

    $updated = DB::table('currency_settings')->where('currency_code', 'NGN')->update([
        'enabled_for_withdrawal' => true, 'in_maintenance' => false, 'minimum_withdrawal' => '1000', 'maximum_withdrawal' => '1000000',
        'withdrawal_fee_rule' => json_encode(['percent' => '0', 'fixed' => '100']),
    ]);

    if (! DB::table('currencies')->where('code', 'NGN')->exists() || $updated === 0) {
        $this->markTestSkipped('NGN or its currency settings are missing from your seeders.');
    }

    withdrawSetting('withdrawals.enabled', SettingType::Boolean->serialize(true));
    withdrawSetting('fx.base_currency', 'NGN');   // so the USD-equivalent value equals the amount and needs no FX data
    Provider::query()->where('slug', 'paystack')->update(['is_enabled' => true]);
    PaymentGateway::query()->where('slug', 'paystack')->update(['is_active' => true, 'supports_withdrawals' => true]);
});

it('stores a payout account encrypted, masked and unverified with a security wait', function () {
    $user = User::factory()->create();

    $id = app(PayoutAccountService::class)->add($user, [
        'channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058',
        'account_number' => '0123 456789', 'account_holder_name' => (string) $user->name,
    ], 'password', '203.0.113.5', 'pest');

    $row = DB::table('payout_accounts')->where('id', $id)->first();

    expect($row->status)->toBe('unverified')->and($row->masked_display)->toBe('Test Bank ****6789')
        ->and($row->destination_ciphertext)->not->toContain('0123456789')
        ->and($row->cooling_off_until)->not->toBeNull()->and((bool) $row->is_default)->toBeTrue()
        ->and(DB::table('payout_account_audits')->where('payout_account_id', $id)->where('action', 'added')->exists())->toBeTrue();

    expect(fn () => app(PayoutAccountService::class)->add($user, [
        'channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058',
        'account_number' => '0123456789', 'account_holder_name' => (string) $user->name,
    ], 'password', null, null))->toThrow(WithdrawalException::class, 'already added');
});

it('needs the right password and a valid account number to add an account', function () {
    $user = User::factory()->create();
    $input = ['channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058', 'account_number' => '0123456789', 'account_holder_name' => (string) $user->name];

    expect(fn () => app(PayoutAccountService::class)->add($user, $input, 'wrong', null, null))->toThrow(WithdrawalException::class, 'password')
        ->and(fn () => app(PayoutAccountService::class)->add($user, ['account_number' => '123'] + $input, 'password', null, null))->toThrow(WithdrawalException::class, 'account number');
});

it('refuses an unverified account and one still in its security wait', function () {
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $id = app(PayoutAccountService::class)->add($user, [
        'channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058',
        'account_number' => '0123456789', 'account_holder_name' => (string) $user->name,
    ], 'password', null, null);

    expect(fn () => withdrawStart($user, $id))->toThrow(WithdrawalException::class, 'waiting for verification');

    DB::table('payout_accounts')->where('id', $id)->update(['status' => 'verified']);

    expect(fn () => withdrawStart($user, $id))->toThrow(WithdrawalException::class, 'security');
    expect(DB::table('withdrawals')->count())->toBe(0)->and(withdrawBalance($user)->isEqualTo('50000'))->toBeTrue();
});

it('reserves the money and sends a first withdrawal to review', function () {
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $w = withdrawStart($user, withdrawAccount($user, used: false));

    expect($w->status)->toBe('pending_review')->and($w->risk_state)->toBe('review')
        ->and(BigDecimal::of((string) $w->net_amount)->isEqualTo('4900'))->toBeTrue()
        ->and(withdrawBalance($user)->isEqualTo('45000'))->toBeTrue()
        ->and(withdrawBalance($user, WalletAccountType::UserReserved)->isEqualTo('5000'))->toBeTrue()
        ->and($w->reserve_transaction_id)->not->toBeNull();
});

it('queues straight away only when every review rule is clear', function () {
    withdrawSetting('withdrawals.auto_approve_enabled', SettingType::Boolean->serialize(true));
    withdrawSetting('withdrawals.manual_review_threshold_usd', '100000');
    withdrawSetting('withdrawals.dual_approval_threshold_usd', '500000');
    $user = User::factory()->create();
    withdrawFund($user, '50000');

    expect(withdrawStart($user, withdrawAccount($user, used: true))->status)->toBe('queued');
});

it('is idempotent and never reserves twice for the same key', function () {
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $account = withdrawAccount($user);
    $key = (string) Str::uuid();

    $first = withdrawStart($user, $account, '5000', $key);
    $second = withdrawStart($user, $account, '5000', $key);

    expect($second->id)->toBe($first->id)->and(DB::table('withdrawals')->count())->toBe(1)
        ->and(withdrawBalance($user)->isEqualTo('45000'))->toBeTrue();
    expect(fn () => withdrawStart($user, $account, '6000', $key))->toThrow(WithdrawalException::class);
});

it('refuses more than the available balance and keeps no row', function () {
    $user = User::factory()->create();
    withdrawFund($user, '3000');

    expect(fn () => withdrawStart($user, withdrawAccount($user), '5000'))->toThrow(WithdrawalException::class, 'enough');
    expect(DB::table('withdrawals')->count())->toBe(0)->and(withdrawBalance($user)->isEqualTo('3000'))->toBeTrue();
});

it('enforces the minimum, the maximum and the daily cap', function () {
    config(['withdrawals.limits.requests_per_minute' => 10]);
    withdrawSetting('withdrawals.daily_limit_usd', '6000');
    $user = User::factory()->create();
    withdrawFund($user, '100000');
    $account = withdrawAccount($user);

    expect(fn () => withdrawStart($user, $account, '999'))->toThrow(WithdrawalException::class, 'minimum')
        ->and(fn () => withdrawStart($user, $account, '1000001'))->toThrow(WithdrawalException::class, 'maximum');

    withdrawStart($user, $account, '5000');

    expect(fn () => withdrawStart($user, $account, '2000'))->toThrow(WithdrawalException::class, 'daily');
});

it('accepts insignificant decimal zeros and rejects excess withdrawal precision', function () {
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $account = withdrawAccount($user);

    expect(fn () => withdrawStart($user, $account, '5000.001'))
        ->toThrow(WithdrawalException::class, 'decimal places');

    $withdrawal = withdrawStart($user, $account, '5000.0000');

    expect(BigDecimal::of((string) $withdrawal->requested_amount)->isEqualTo('5000'))->toBeTrue();
});

it('lets the user cancel while in review and returns the money once', function () {
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $w = withdrawStart($user, withdrawAccount($user, used: false));

    $row = app(WithdrawalService::class)->cancel($user, $w->uuid);

    expect($row->status)->toBe('canceled')->and(withdrawBalance($user)->isEqualTo('50000'))->toBeTrue()
        ->and(withdrawBalance($user, WalletAccountType::UserReserved)->isZero())->toBeTrue();
    expect(fn () => app(WithdrawalService::class)->cancel($user, $w->uuid))->toThrow(WithdrawalException::class);
    expect(fn () => app(WithdrawalService::class)->cancel(User::factory()->create(), $w->uuid))->toThrow(WithdrawalException::class, 'not found');
});

it('queues after one admin approval below the dual threshold', function () {
    [$admin] = withdrawAdmins(1);
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $w = withdrawStart($user, withdrawAccount($user));

    $result = app(WithdrawalApprovalService::class)->approve($w->uuid, $admin, 'Checked the account and history.');

    expect($result['queued'])->toBeTrue()->and($result['row']->status)->toBe('queued')->and((int) $result['row']->approved_by)->toBe($admin);
});

it('needs two different admins above the dual threshold', function () {
    withdrawSetting('withdrawals.dual_approval_threshold_usd', '3000');
    [$a, $b] = withdrawAdmins(2);
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $w = withdrawStart($user, withdrawAccount($user));
    $service = app(WithdrawalApprovalService::class);

    expect($service->approve($w->uuid, $a, 'First check done properly.')['queued'])->toBeFalse();
    expect(fn () => $service->approve($w->uuid, $a, 'Trying to approve it twice.'))->toThrow(WithdrawalException::class, 'different admin');

    $second = $service->approve($w->uuid, $b, 'Second check done properly.');

    expect($second['queued'])->toBeTrue()->and((int) $second['row']->second_approved_by)->toBe($b);
});

it('returns the money when staff reject', function () {
    [$admin] = withdrawAdmins(1);
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $w = withdrawStart($user, withdrawAccount($user));

    $row = app(WithdrawalApprovalService::class)->reject($w->uuid, $admin, 'The account details look suspicious.');

    expect($row->status)->toBe('rejected')->and(withdrawBalance($user)->isEqualTo('50000'))->toBeTrue();
});

it('refuses approval when the payout account changed after the request', function () {
    [$admin] = withdrawAdmins(1);
    $user = User::factory()->create();
    withdrawFund($user, '50000');
    $account = withdrawAccount($user);
    $w = withdrawStart($user, $account);
    DB::table('payout_accounts')->where('id', $account)->update(['fingerprint' => str_repeat('a', 64)]);

    expect(fn () => app(WithdrawalApprovalService::class)->approve($w->uuid, $admin, 'Approving after the account changed.'))
        ->toThrow(WithdrawalException::class, 'changed');
    expect(DB::table('withdrawals')->where('uuid', $w->uuid)->value('status'))->toBe('pending_review');
});

it('does not offer withdrawals when no minimum or maximum is set', function () {
    DB::table('currency_settings')->where('currency_code', 'NGN')->update(['minimum_withdrawal' => null]);
    $user = User::factory()->create();
    withdrawFund($user, '50000');

    expect(fn () => withdrawStart($user, withdrawAccount($user)))->toThrow(WithdrawalException::class, 'not available');
});