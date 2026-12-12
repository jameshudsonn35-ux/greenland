<?php

use App\Enums\SettingType;
use App\Models\Deposit;
use App\Models\FxProvider;
use App\Models\FxRateSnapshot;
use App\Models\PaymentGateway;
use App\Models\Provider;
use App\Models\Setting;
use App\Models\User;
use App\Services\Deposits\DepositCatalog;
use App\Services\Deposits\DepositException;
use App\Services\Deposits\DepositFxQuoteService;
use App\Services\Deposits\DepositQuoter;
use App\Services\Deposits\DepositService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PaymentGatewaySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function limitsGateway(): PaymentGateway
{
    return PaymentGateway::query()->where('slug', 'paystack')->firstOrFail();
}

function limitsSetLimits(?string $min, ?string $max): void
{
    DB::table('currency_settings')->where('currency_code', 'NGN')->update(['minimum_deposit' => $min, 'maximum_deposit' => $max]);
}

function limitsFxRate(): void
{
    $provider = FxProvider::query()->create([
        'slug' => 'test-fx-'.Str::lower(Str::random(8)),
        'name' => 'Test FX',
        'is_active' => true,
        'priority' => 1,
    ]);

    FxRateSnapshot::query()->create([
        'fx_provider_id' => $provider->getKey(),
        'base_currency' => 'USD',
        'quote_currency' => 'NGN',
        'rate' => '1500',
        'provider_observed_at' => now(),
        'fetched_at' => now(),
        'source_label' => 'Test FX',
        'is_stale' => false,
        'quality_status' => 'ok',
    ]);
}

function limitsFxQuote(User $user, PaymentGateway $gateway, string $amount): string
{
    $quote = app(DepositQuoter::class)->quote($user, (int) $gateway->getKey(), 'NGN', $amount);

    return app(DepositFxQuoteService::class)->create($user, $quote)->quote_uuid;
}

beforeEach(function () {
    Notification::fake();
    $this->seed(CurrencySeeder::class);
    $this->seed(SettingSeeder::class);
    $this->seed(PaymentGatewaySeeder::class);

    $updated = DB::table('currency_settings')->where('currency_code', 'NGN')->update(['enabled_for_deposit' => true, 'in_maintenance' => false]);

    if (! DB::table('currencies')->where('code', 'NGN')->exists() || $updated === 0) {
        $this->markTestSkipped('NGN or its currency settings are missing from your seeders.');
    }

    Setting::query()->where('key', 'deposits.enabled')->update(['value' => SettingType::Boolean->serialize(true)]);
    Setting::flush();
    Provider::query()->where('slug', 'paystack')->update(['is_enabled' => true]);
    PaymentGateway::query()->where('slug', 'paystack')->update(['is_active' => true]);
    config()->set('services_secrets.PAYSTACK_SECRET_KEY', 'sk_test_secret');
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']])]);
});

it('seeds implemented gateways inactive until configured and never offers them', function () {
    expect(PaymentGateway::query()->where('slug', 'stripe')->value('is_active'))->toBeFalsy()
        ->and(PaymentGateway::query()->where('slug', 'stripe')->value('provider_id'))->not->toBeNull()
        ->and(PaymentGateway::query()->where('slug', 'stripe')->value('provider_account_id'))->not->toBeNull()
        ->and(PaymentGateway::query()->where('slug', 'crypto')->exists())->toBeTrue();

    limitsSetLimits('1000', '1000000');
    $names = collect(app(DepositCatalog::class)->options(User::factory()->create()))->pluck('name')->all();

    expect($names)->toBe(['Paystack']);
});

it('offers no currency and refuses a quote when the minimum or maximum is missing', function () {
    $user = User::factory()->create();

    limitsSetLimits(null, '1000000');
    expect(app(DepositCatalog::class)->options($user))->toBe([])
        ->and(fn () => app(DepositQuoter::class)->quote($user, (int) limitsGateway()->getKey(), 'NGN', '5000'))->toThrow(DepositException::class);

    limitsSetLimits('1000', null);
    expect(app(DepositCatalog::class)->options($user))->toBe([]);
});

it('builds quick amounts from the currency minimum, never from a fixed 10', function () {
    limitsSetLimits('1000', '1000000');

    $quick = app(DepositCatalog::class)->options(User::factory()->create())[0]['currencies'][0]['quick'];

    expect($quick)->toBe(['1000', '5000', '10000', '25000', '50000']);
});

it('keeps quick amounts inside the maximum and honours an explicit list', function () {
    limitsSetLimits('1000', '12000');
    expect(app(DepositCatalog::class)->options(User::factory()->create())[0]['currencies'][0]['quick'])->toBe(['1000', '5000', '10000']);

    $gateway = limitsGateway();
    $gateway->config = array_replace_recursive((array) $gateway->config, ['quick' => ['NGN' => ['2000', '3000', '99999999']]]);
    $gateway->save();

    expect(app(DepositCatalog::class)->options(User::factory()->create())[0]['currencies'][0]['quick'])->toBe(['2000', '3000']);
});

it('enforces the minimum and the maximum', function () {
    limitsSetLimits('1000', '10000');
    limitsFxRate();
    $user = User::factory()->create();
    $quote = fn (string $a) => app(DepositQuoter::class)->quote($user, (int) limitsGateway()->getKey(), 'NGN', $a);

    expect(fn () => $quote('999'))->toThrow(DepositException::class)
        ->and(fn () => $quote('10001'))->toThrow(DepositException::class)
        ->and($quote('1000')->total)->toBe('1000.00')
        ->and($quote('10000')->total)->toBe('10000.00');
});

it('stops a user from passing the daily cap', function () {
    limitsSetLimits('1000', '100000');
    $gateway = limitsGateway();
    $gateway->config = array_replace_recursive((array) $gateway->config, ['limits' => ['NGN' => ['daily' => '6000']]]);
    $gateway->save();
    limitsFxRate();
    $user = User::factory()->create();
    $start = fn (string $a) => app(DepositService::class)->start(
        $user,
        (int) $gateway->getKey(),
        'NGN',
        $a,
        (string) Str::uuid(),
        '203.0.113.5',
        limitsFxQuote($user, $gateway, $a),
    );

    $start('5000');

    expect(fn () => $start('2000'))->toThrow(DepositException::class, 'up to');
    expect($start('1000')->status)->toBe('awaiting_payment');
    expect(fn () => $start('1000'))->toThrow(DepositException::class, 'daily');
    expect(Deposit::query()->where('user_id', $user->getKey())->count())->toBe(2);
});