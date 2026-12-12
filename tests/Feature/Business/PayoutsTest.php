<?php

use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\PaymentGateway;
use App\Models\Provider;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\WithdrawalNotification;
use App\Services\Wallet\Contracts\WalletReader;
use App\Services\Wallet\LedgerWalletReader;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Services\Withdrawals\PayoutAccountService;
use Brick\Math\BigDecimal;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\SellerPlanSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function businessPayoutSetting(string $key, string $value): void
{
    Setting::query()->where('key', $key)->update(['value' => $value]);
    Setting::flush();
}

function createBusinessPayoutSeller(string $currency = 'NGN'): User
{
    $seller = User::factory()->create([
        'display_currency' => $currency,
        'email_verified_at' => now(),
    ]);
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();

    SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => $price->amount,
        'commission_rate_snapshot' => $plan->getAttribute('commission_rate'),
        'plan_version' => $plan->version,
    ]);

    $seller->sellerProfile()->create([
        'store_name' => 'Payout Test Store',
        'slug' => 'payout-test-'.$seller->getKey(),
    ]);

    return $seller;
}

function fundBusinessPayoutWallet(User $seller, string $amount): void
{
    DB::transaction(function () use ($seller, $amount): void {
        $ledger = app(WalletLedgerPostingService::class);
        $orderHold = $ledger->systemAccount(WalletAccountType::OrderHold, 'NGN');
        $orderHold->forceFill(['allow_negative' => true])->save();
        $available = $ledger->userAccount($seller, WalletAccountType::UserAvailable, 'NGN', create: true);

        $ledger->post(
            idempotencyKey: 'business-payout-test-sale:'.Str::uuid(),
            kind: WalletEntryKind::Sale,
            currency: 'NGN',
            gross: $amount,
            fee: '0',
            net: $amount,
            user: $seller,
            reference: $seller,
            description: 'Business payout test sale',
            lines: [
                ['account_id' => (int) $orderHold->getKey(), 'debit' => $amount, 'credit' => '0'],
                ['account_id' => (int) $available->getKey(), 'debit' => '0', 'credit' => $amount],
            ],
        );
    });
}

function createBusinessPayoutAccount(User $seller): int
{
    $id = app(PayoutAccountService::class)->add($seller, [
        'channel' => 'bank',
        'country_code' => 'NG',
        'currency_code' => 'NGN',
        'bank_name' => 'Test Bank',
        'bank_code' => '058',
        'account_number' => '0123456789',
        'account_holder_name' => (string) $seller->name,
    ], 'password', '203.0.113.5', 'pest');

    DB::table('payout_accounts')->where('id', $id)->update([
        'status' => 'verified',
        'verified_at' => now(),
        'cooling_off_until' => null,
        'last_used_at' => now(),
    ]);

    return $id;
}

function businessPayoutBalance(User $seller, WalletAccountType $type): BigDecimal
{
    $balance = DB::table('wallet_accounts')
        ->where('owner_type', $seller->getMorphClass())
        ->where('owner_id', $seller->getKey())
        ->where('type', $type->value)
        ->where('currency_code', 'NGN')
        ->value('ledger_balance');

    return BigDecimal::of((string) ($balance ?? '0'));
}

beforeEach(function (): void {
    $this->seed([
        CurrencySeeder::class,
        SellerPlanSeeder::class,
        SettingSeeder::class,
        PaymentGatewaySeeder::class,
    ]);

    $updated = DB::table('currency_settings')->where('currency_code', 'NGN')->update([
        'enabled_for_withdrawal' => true,
        'in_maintenance' => false,
        'minimum_withdrawal' => '1000',
        'maximum_withdrawal' => '1000000',
        'withdrawal_fee_rule' => json_encode(['percent' => '0', 'fixed' => '100']),
    ]);

    if (! DB::table('currencies')->where('code', 'NGN')->exists() || $updated === 0) {
        $this->markTestSkipped('NGN or its currency settings are missing from the seeders.');
    }

    businessPayoutSetting('withdrawals.enabled', SettingType::Boolean->serialize(true));
    businessPayoutSetting('fx.base_currency', 'NGN');
    Provider::query()->where('slug', 'paystack')->update(['is_enabled' => true]);
    PaymentGateway::query()->where('slug', 'paystack')->update([
        'is_active' => true,
        'supports_withdrawals' => true,
    ]);
});

it('reuses the standard wallet withdrawal flow from the business workspace', function (): void {
    $seller = createBusinessPayoutSeller();
    fundBusinessPayoutWallet($seller, '50000');
    $account = createBusinessPayoutAccount($seller);

    $page = $this->actingAs($seller)->get(route('seller.payouts.index'));

    $page->assertOk()
        ->assertSee('Business payouts')
        ->assertSee('Business and personal pages share the same available wallet balance and saved payout accounts.')
        ->assertViewHas('businessWorkspace', true)
        ->assertViewHas('config', fn (array $config): bool => $config['urls']['quote'] === route('seller.payouts.quote')
            && $config['urls']['store'] === route('seller.payouts.store')
            && $config['urls']['accountStore'] === route('seller.payouts.accounts.store')
            && isset($config['accounts'][0]['urls']['default'])
            && $config['accounts'][0]['urls']['default'] === route('seller.payouts.accounts.default', ['account' => $account]));

    $this->actingAs($seller)->postJson(route('seller.payouts.quote'), [
        'account_id' => $account,
        'amount' => '5000',
    ])->assertOk()->assertJsonStructure(['quote' => ['amount', 'fee', 'net', 'remaining', 'account']]);

    Notification::fake();

    $response = $this->actingAs($seller)->postJson(route('seller.payouts.store'), [
        'account_id' => $account,
        'amount' => '5000',
        'password' => 'password',
        'client_key' => (string) Str::uuid(),
    ]);

    $response->assertOk()->assertJsonPath('status', 'pending_review');
    $uuid = (string) $response->json('uuid');
    expect($response->json('redirect'))->toBe(route('seller.payouts.show', ['withdrawal' => $uuid]));
    $this->assertDatabaseHas('withdrawals', [
        'uuid' => $uuid,
        'user_id' => $seller->getKey(),
        'status' => 'pending_review',
    ]);
    expect(businessPayoutBalance($seller, WalletAccountType::UserAvailable)->isEqualTo('45000'))->toBeTrue();
    expect(businessPayoutBalance($seller, WalletAccountType::UserReserved)->isEqualTo('5000'))->toBeTrue();

    $this->actingAs($seller)
        ->get(route('seller.payouts.history'))
        ->assertOk()
        ->assertSee('Business payout history')
        ->assertSee(route('seller.payouts.show', ['withdrawal' => $uuid]), false);

    $this->actingAs($seller)
        ->get(route('seller.payouts.show', ['withdrawal' => $uuid]))
        ->assertOk()
        ->assertSee(route('seller.wallet'), false);

    $this->actingAs($seller)
        ->post(route('seller.payouts.cancel', ['withdrawal' => $uuid]))
        ->assertRedirect(route('seller.payouts.show', ['withdrawal' => $uuid]));

    $this->assertDatabaseHas('withdrawals', [
        'uuid' => $uuid,
        'status' => 'canceled',
    ]);
    expect(businessPayoutBalance($seller, WalletAccountType::UserAvailable)->isEqualTo('50000'))->toBeTrue();
    expect(businessPayoutBalance($seller, WalletAccountType::UserReserved)->isZero())->toBeTrue();
    Notification::assertSentTo($seller, WithdrawalNotification::class);
});

it('redirects users without an active business account to onboarding', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->get(route('seller.payouts.index'))
        ->assertRedirect(route('seller.onboarding'));
});

it('links the business wallet to the business payout view', function (): void {
    $seller = createBusinessPayoutSeller();
    fundBusinessPayoutWallet($seller, '50000');
    $this->app->bind(WalletReader::class, LedgerWalletReader::class);

    $this->actingAs($seller)
        ->get(route('seller.wallet'))
        ->assertOk()
        ->assertSee(route('seller.payouts.index'), false);
});
