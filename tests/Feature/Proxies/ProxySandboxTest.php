<?php

use App\Enums\ProxyProvisionOutcome;
use App\Jobs\Proxies\ProvisionProxyOrder;
use App\Livewire\Proxies\ProxiesHub;
use App\Models\Currency;
use App\Models\ProviderAccount;
use App\Models\ProxyProduct;
use App\Models\Setting;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Providers\Proxies\Data\ProxyProvisionRequest;
use App\Services\Providers\Proxies\ProxyApiConfig;
use App\Services\Providers\Proxies\ProxyProviderManager;
use App\Services\Proxies\ProxyPurchaseService;
use Database\Seeders\LocalProxySandboxSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function setProxySandboxSetting(string $key, bool $value): void
{
    Setting::query()->updateOrCreate(
        ['key' => $key],
        [
            'value' => $value ? '1' : '0',
            'type' => 'boolean',
            'group' => 'services',
            'label' => $key,
            'default_value' => $value ? '1' : '0',
            'is_public' => false,
        ],
    );
}

it('refuses to seed or enable the local adapter outside the local environment', function (): void {
    $previousEnvironment = app()->environment();
    app()['env'] = 'production';

    try {
        expect(app(ProxyApiConfig::class)->get('local_sandbox')->enabled)->toBeFalse()
            ->and(fn () => app(LocalProxySandboxSeeder::class)->run())
            ->toThrow(RuntimeException::class, 'APP_ENV=local');

        $this->assertDatabaseCount('providers', 0);
    } finally {
        app()['env'] = $previousEnvironment;
    }
});

it('seeds a visible simulated offer and provisions non-routable credentials without HTTP', function (): void {
    $previousEnvironment = app()->environment();
    app()['env'] = 'local';

    try {
        Http::preventStrayRequests();
        $this->seed(LocalProxySandboxSeeder::class);
        $this->seed(LocalProxySandboxSeeder::class);

        $this->assertDatabaseCount('providers', 1);
        $this->assertDatabaseCount('provider_accounts', 1);
        $this->assertDatabaseCount('proxy_products', 1);

        $product = ProxyProduct::query()->sellable()->firstOrFail();

        expect($product->provider_api)->toBe('local_sandbox')
            ->and($product->name)->toBe('Local test: Simulated Residential Proxy');

        Livewire::actingAs(User::factory()->create())
            ->test(ProxiesHub::class)
            ->assertSee($product->name);

        $adapter = app(ProxyProviderManager::class)->for('local_sandbox');
        $result = $adapter->provision(new ProxyProvisionRequest(
            idempotencyKey: 'sandbox-order-client-key-001',
            orderReference: 'LOCAL-ORDER-001',
            providerSku: 'local-simulated-residential-1gb',
            proxyType: $product->proxy_type,
            pricingModel: $product->pricing_model,
            quantity: '1.000',
            bytesPerGb: 1000000000,
            countryIso2: null,
            termDays: null,
            username: 'local-test-user',
            password: 'local-test-password',
        ));

        expect($result->outcome)->toBe(ProxyProvisionOutcome::Allocated)
            ->and($result->credentials[0]->host)->toBe('proxy.local.invalid');

        Http::assertNothingSent();
    } finally {
        app()['env'] = $previousEnvironment;
    }
});

it('creates sandbox orders using the sandbox account and queues local provisioning', function (): void {
    $previousEnvironment = app()->environment();
    app()['env'] = 'local';

    try {
        Http::preventStrayRequests();
        $this->seed(LocalProxySandboxSeeder::class);
        Queue::fake();

        Currency::query()->create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'symbol' => '$',
            'decimal_places' => 2,
            'is_fiat' => true,
            'is_active' => true,
        ]);

        setProxySandboxSetting('payments.checkout_enabled', true);
        setProxySandboxSetting('tax.enabled', false);
        setProxySandboxSetting('auth.email_verification_required', false);

        $payments = Mockery::mock(OrderPaymentHandler::class);
        $payments->shouldReceive('isAvailable')->andReturn(true);
        $payments->shouldReceive('collect')->once();
        app()->instance(OrderPaymentHandler::class, $payments);

        $buyer = User::factory()->create(['email_verified_at' => now()]);
        $product = ProxyProduct::query()->sellable()->firstOrFail();

        $proxyOrder = app(ProxyPurchaseService::class)->purchase(
            buyer: $buyer,
            productId: (int) $product->getKey(),
            clientKey: 'proxy-sandbox-client-0001',
            quantity: '1',
            seenAmount: '0.05',
            ip: '192.0.2.25',
        );

        expect($proxyOrder->providerAccount->environment)->toBe('sandbox')
            ->and(ProviderAccount::query()->findOrFail($proxyOrder->provider_account_id)->environment)->toBe('sandbox');

        Queue::assertPushed(ProvisionProxyOrder::class, 1);
        Http::assertNothingSent();
    } finally {
        app()['env'] = $previousEnvironment;
    }
});
