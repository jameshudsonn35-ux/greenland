<?php

use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Services\Boost\BoostCatalogSync;
use App\Services\Boost\BoostOrderException;
use App\Services\Boost\BoostOrderService;
use App\Services\Boost\BoostPublisher;
use App\Services\Boost\BoostSettlement;
use App\Services\Boost\Contracts\BoostFunds;
use App\Services\Boost\WalletBoostFunds;
use App\Services\Wallet\WalletLedgerPostingService;
use App\Support\Marketplace\MoneyMath;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\ProviderCatalogSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\SocialMediaPlatformSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function boostFundsBalance(string $code): string
{
    return (string) MoneyMath::normalize(WalletAccount::query()->where('code', $code)->value('ledger_balance') ?? '0');
}

function boostFundsFund(User $user, string $amount): void
{
    DB::transaction(function () use ($user, $amount) {
        $ledger = app(WalletLedgerPostingService::class);
        $account = $ledger->userAccount($user, WalletAccountType::UserAvailable, 'USD', create: true);
        $clearing = $ledger->systemAccount(WalletAccountType::ProviderClearing, 'USD');
        $clearing->forceFill(['allow_negative' => true])->save();
        $ledger->post(
            idempotencyKey: 'test-fund-'.$user->getKey(), kind: WalletEntryKind::Sale, currency: 'USD', gross: $amount, fee: '0', net: $amount,
            user: $user, reference: $user, description: 'Test funding',
            lines: [
                ['account_id' => (int) $clearing->getKey(), 'debit' => $amount, 'credit' => '0'],
                ['account_id' => (int) $account->getKey(), 'debit' => '0', 'credit' => $amount],
            ],
        );
    });
}

function boostFundsUserBalance(User $user): string
{
    return (string) MoneyMath::normalize(WalletAccount::query()->where('owner_id', $user->getKey())->where('type', WalletAccountType::UserAvailable->value)->value('ledger_balance'));
}

beforeEach(function () {
    Storage::fake('public');
    Queue::fake();
    $this->seed(CurrencySeeder::class);
    $this->seed(SettingSeeder::class);

    $updated = DB::table('currency_settings')->where('currency_code', 'USD')->update([
        'enabled_for_checkout' => true, 'enabled_for_refunds' => true, 'in_maintenance' => false,
    ]);

    if (! DB::table('currencies')->where('code', 'USD')->exists() || $updated === 0) {
        $this->markTestSkipped('USD or its currency settings are missing from your seeders.');
    }

    $this->seed(SocialMediaPlatformSeeder::class);
    $this->seed(ProviderCatalogSeeder::class);
    DB::table('providers')->where('slug', 'justanotherpanel')->update(['commercial_approved_at' => now()]);
    DB::table('settings')->whereIn('key', [
        'services.social_boost.enabled',
        'services.social_engagement.enabled',
        'boost.compliance_approved',
        'payments.checkout_enabled',
        'payments.wallet_enabled',
        'orders.protection_enabled',
    ])->update(['value' => '1']);
    DB::table('settings')->where('key', 'orders.protection_mechanism')->update(['value' => 'internal_restricted']);
    Setting::flush();
    config()->set('services_secrets.BOOST_JAP_API_URL', 'https://panel.test/api/v2');
    config()->set('services_secrets.BOOST_JAP_API_KEY', 'KEY');
    config()->set('boost.providers.justanotherpanel', ['currency' => 'USD']);

    Http::fake(['panel.test/*' => fn ($request) => Http::response($request['action'] === 'services'
        ? [['service' => 7, 'name' => 'Instagram Followers', 'type' => 'Default', 'category' => 'Instagram', 'rate' => '0.90', 'min' => 100, 'max' => 10000, 'refill' => true, 'cancel' => true]]
        : ['balance' => '10', 'currency' => 'USD'])]);

    app(BoostCatalogSync::class)->run('justanotherpanel');
    $id = (int) DB::table('provider_service_mappings')->value('id');
    $publisher = app(BoostPublisher::class);
    $this->serviceId = $publisher->publish($id, 'instagram', 'followers', 'Instagram followers', '25')['service_id'];
    $publisher->markTested($id, true, 'Tested with a small real order.');
    $publisher->goLive($id, 'Approved after the pilot test.');
    app()->instance(BoostFunds::class, app(WalletBoostFunds::class));
});

function boostFundsPlace(User $user, int $serviceId): int
{
    $service = app(BoostOrderService::class);

    return (int) $service->place($user, $serviceId, 1000, 'https://www.instagram.com/someone', (string) Str::uuid(), $service->quote($serviceId, 1000)->total, null)->getKey();
}

it('holds the full total from the buyer wallet', function () {
    $user = User::factory()->create();
    boostFundsFund($user, '100');
    $orderId = boostFundsPlace($user, $this->serviceId);

    expect(boostFundsUserBalance($user))->toBe('98.87000000')
        ->and(boostFundsBalance('order_hold:USD'))->toBe('1.13000000')
        ->and(DB::table('orders')->where('id', $orderId)->value('payment_state'))->toBe('paid');
});

it('refuses an order and holds nothing when the wallet is too low', function () {
    $user = User::factory()->create();
    boostFundsFund($user, '0.50');

    expect(fn () => boostFundsPlace($user, $this->serviceId))->toThrow(BoostOrderException::class);
    expect(boostFundsUserBalance($user))->toBe('0.50000000')->and(DB::table('orders')->value('status'))->toBe('canceled');
});

it('settles a partial delivery: delivered part to revenue, the rest back to the buyer', function () {
    $user = User::factory()->create();
    boostFundsFund($user, '100');
    $orderId = boostFundsPlace($user, $this->serviceId);

    expect(app(BoostSettlement::class)->finalise($orderId, 750, 'provider_partial'))->toBeTrue()
        ->and(app(BoostSettlement::class)->finalise($orderId, 750, 'provider_partial'))->toBeFalse();

    expect(boostFundsUserBalance($user))->toBe('99.16000000')
        ->and(boostFundsBalance('platform_fees:USD'))->toBe('0.84000000')
        ->and(boostFundsBalance('order_hold:USD'))->toBe('0.00000000')
        ->and(DB::table('orders')->where('id', $orderId)->value('status'))->toBe('partially_refunded');

    expect(MoneyMath::decimal((string) WalletLedgerEntry::query()->sum('debit'))->compareTo(MoneyMath::decimal((string) WalletLedgerEntry::query()->sum('credit'))))->toBe(0);
});

it('refunds the whole amount when nothing was delivered', function () {
    $user = User::factory()->create();
    boostFundsFund($user, '100');
    $orderId = boostFundsPlace($user, $this->serviceId);

    app(BoostSettlement::class)->refundUnfulfilled((int) DB::table('order_items')->where('order_id', $orderId)->value('id'), 'no_provider');

    expect(boostFundsUserBalance($user))->toBe('100.00000000')->and(boostFundsBalance('order_hold:USD'))->toBe('0.00000000')
        ->and(DB::table('orders')->where('id', $orderId)->value('status'))->toBe('refunded');
});
