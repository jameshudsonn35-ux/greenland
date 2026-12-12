<?php

use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\PaymentGateway;
use App\Models\Provider;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Services\Withdrawals\PayoutAccountService;
use App\Services\Withdrawals\WithdrawalService;
use Brick\Math\BigDecimal;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function wpSetting(string $key, string $value): void
{
    Setting::query()->where('key', $key)->update(['value' => $value]);
    Setting::flush();
}

function wpFund(User $user, string $amount): void
{
    DB::transaction(function () use ($user, $amount) {
        $ledger = app(WalletLedgerPostingService::class);
        $account = $ledger->userAccount($user, WalletAccountType::UserAvailable, 'NGN', create: true);
        $clearing = $ledger->systemAccount(WalletAccountType::ProviderClearing, 'NGN');
        $clearing->forceFill(['allow_negative' => true])->save();
        $ledger->post(
            idempotencyKey: 'wp-fund-'.$user->getKey(), kind: WalletEntryKind::Deposit, currency: 'NGN', gross: $amount, fee: '0', net: $amount,
            user: $user, reference: $user, description: 'Test funding',
            lines: [
                ['account_id' => (int) $clearing->getKey(), 'debit' => $amount, 'credit' => '0'],
                ['account_id' => (int) $account->getKey(), 'debit' => '0', 'credit' => $amount],
            ],
        );
    });
}

function wpBalance(User $user): BigDecimal
{
    return BigDecimal::of((string) (WalletAccount::query()->where('owner_id', $user->getKey())->where('type', 'user_available')->value('ledger_balance') ?? '0'));
}

function wpAccount(User $user, string $number = '0123456789'): int
{
    $id = app(PayoutAccountService::class)->add($user, [
        'channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058',
        'account_number' => $number, 'account_holder_name' => (string) $user->name,
    ], 'password', '203.0.113.5', 'pest');

    DB::table('payout_accounts')->where('id', $id)->update(['status' => 'verified', 'verified_at' => now(), 'cooling_off_until' => null, 'last_used_at' => now()]);

    return $id;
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

    wpSetting('withdrawals.enabled', SettingType::Boolean->serialize(true));
    wpSetting('fx.base_currency', 'NGN');
    Provider::query()->where('slug', 'paystack')->update(['is_enabled' => true]);
    PaymentGateway::query()->where('slug', 'paystack')->update(['is_active' => true, 'supports_withdrawals' => true]);
});

it('sends guests to log in', function () {
    $this->get(route('wallet.withdraw.index'))->assertRedirect();
    $this->get(route('wallet.withdraw.history'))->assertRedirect();
});

it('shows a paused state when withdrawals are switched off', function () {
    wpSetting('withdrawals.enabled', SettingType::Boolean->serialize(false));

    $this->actingAs(User::factory()->create())->get(route('wallet.withdraw.index'))->assertOk()->assertSee('Withdrawals are paused');
});

it('shows the form and the payout accounts', function () {
    $user = User::factory()->create();
    wpFund($user, '50000');
    wpAccount($user);

    $this->actingAs($user)->get(route('wallet.withdraw.index'))->assertOk()->assertSee('Withdraw funds')->assertSee('Test Bank ****6789');
});

it('quotes the fee taken from the amount', function () {
    $user = User::factory()->create();
    wpFund($user, '50000');
    $account = wpAccount($user);

    $this->actingAs($user)->postJson(route('wallet.withdraw.quote'), ['account_id' => $account, 'amount' => '5000'])
        ->assertOk()->assertJsonPath('quote.fee_is_zero', false)->assertJsonStructure(['quote' => ['amount', 'fee', 'net', 'remaining', 'account']]);
    $this->actingAs($user)->postJson(route('wallet.withdraw.quote'), ['account_id' => $account, 'amount' => '500'])
        ->assertStatus(422)->assertJsonStructure(['message']);
});

it('requests a withdrawal with the right password and reserves the money', function () {
    $user = User::factory()->create();
    wpFund($user, '50000');
    $account = wpAccount($user);

    $this->actingAs($user)->postJson(route('wallet.withdraw.store'), [
        'account_id' => $account, 'amount' => '5000', 'password' => 'password', 'client_key' => (string) Str::uuid(),
    ])->assertOk()->assertJsonPath('status', 'pending_review')->assertJsonStructure(['redirect', 'uuid', 'status']);

    expect(DB::table('withdrawals')->count())->toBe(1)->and(wpBalance($user)->isEqualTo('45000'))->toBeTrue();
});

it('refuses a wrong password and reserves nothing', function () {
    $user = User::factory()->create();
    wpFund($user, '50000');
    $account = wpAccount($user);

    $this->actingAs($user)->postJson(route('wallet.withdraw.store'), [
        'account_id' => $account, 'amount' => '5000', 'password' => 'nope', 'client_key' => (string) Str::uuid(),
    ])->assertStatus(422)->assertJsonPath('message', 'The password you entered is not correct.');

    expect(DB::table('withdrawals')->count())->toBe(0)->and(wpBalance($user)->isEqualTo('50000'))->toBeTrue();
});

it('locks out repeated wrong passwords, even for the right one afterwards', function () {
    $user = User::factory()->create();
    wpFund($user, '50000');
    $account = wpAccount($user);
    $payload = fn (string $pw) => ['account_id' => $account, 'amount' => '5000', 'password' => $pw, 'client_key' => (string) Str::uuid()];

    foreach (range(1, 5) as $i) {
        $this->actingAs($user)->postJson(route('wallet.withdraw.store'), $payload('wrong'.$i))->assertStatus(422);
    }

    $this->actingAs($user)->postJson(route('wallet.withdraw.store'), $payload('password'))
        ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Too many'));
    expect(DB::table('withdrawals')->count())->toBe(0);
});

it('shows a withdrawal only to its owner', function () {
    $owner = User::factory()->create();
    wpFund($owner, '50000');
    $w = app(WithdrawalService::class)->request($owner, wpAccount($owner), '5000', 'password', (string) Str::uuid(), null);

    $this->actingAs($owner)->get(route('wallet.withdraw.show', ['withdrawal' => $w->uuid]))->assertOk()->assertSee('Under review');
    $this->actingAs(User::factory()->create())->get(route('wallet.withdraw.show', ['withdrawal' => $w->uuid]))->assertNotFound();
    $this->actingAs($owner)->get(route('wallet.withdraw.history'))->assertOk()->assertSee(strtoupper(substr($w->uuid, 0, 8)));
});

it('cancels from the page and returns the money', function () {
    $user = User::factory()->create();
    wpFund($user, '50000');
    $w = app(WithdrawalService::class)->request($user, wpAccount($user), '5000', 'password', (string) Str::uuid(), null);

    $this->actingAs($user)->post(route('wallet.withdraw.cancel', ['withdrawal' => $w->uuid]))
        ->assertRedirect(route('wallet.withdraw.show', ['withdrawal' => $w->uuid]));

    expect(DB::table('withdrawals')->where('uuid', $w->uuid)->value('status'))->toBe('canceled')->and(wpBalance($user)->isEqualTo('50000'))->toBeTrue();
});

it('adds a payout account with the password and keeps it unverified', function () {
    $user = User::factory()->create();
    $payload = ['channel' => 'bank', 'country_code' => 'NG', 'currency_code' => 'NGN', 'bank_name' => 'Test Bank', 'bank_code' => '058', 'account_number' => '0123456789', 'account_holder_name' => (string) $user->name];

    $this->actingAs($user)->postJson(route('wallet.withdraw.accounts.store'), $payload + ['password' => 'wrong'])->assertStatus(422);
    $this->actingAs($user)->postJson(route('wallet.withdraw.accounts.store'), $payload + ['password' => 'password'])->assertOk()->assertJsonPath('reload', true);

    expect(DB::table('payout_accounts')->where('user_id', $user->getKey())->value('status'))->toBe('unverified');
});

it('changes the default account and removes one with the password', function () {
    $user = User::factory()->create();
    $first = wpAccount($user);
    $second = wpAccount($user, '0123456780');

    $this->actingAs($user)->postJson(route('wallet.withdraw.accounts.default', ['account' => $second]))->assertOk();
    expect((bool) DB::table('payout_accounts')->where('id', $second)->value('is_default'))->toBeTrue();

    $this->actingAs($user)->postJson(route('wallet.withdraw.accounts.remove', ['account' => $first]), ['password' => 'nope'])->assertStatus(422);
    $this->actingAs($user)->postJson(route('wallet.withdraw.accounts.remove', ['account' => $first]), ['password' => 'password'])->assertOk();

    expect(DB::table('payout_accounts')->where('id', $first)->value('status'))->toBe('removed');
    $this->actingAs(User::factory()->create())->postJson(route('wallet.withdraw.accounts.default', ['account' => $second]))->assertStatus(422);
});