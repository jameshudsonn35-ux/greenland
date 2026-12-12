<?php

use App\Enums\ProxyOfferReviewStatus;
use App\Enums\ProxyOrderStatus;
use App\Enums\ProxyPricingModel;
use App\Enums\ProxyProtocol;
use App\Enums\ProxyRotationMode;
use App\Enums\ProxyType;
use App\Exceptions\ProxyPurchaseException;
use App\Jobs\Proxies\ProvisionProxyOrder;
use App\Livewire\Proxies\ProxiesHub;
use App\Livewire\Proxies\ProxyOrderShow;
use App\Models\Currency;
use App\Models\Provider;
use App\Models\ProxyProduct;
use App\Models\Setting;
use App\Models\User;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Proxies\ProxyPurchaseService;
use Database\Seeders\ProviderCatalogSeeder;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

function setProxyPurchaseSetting(string $key, bool $value): void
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

function prepareProxyPurchaseTest(TestCase $test): ProxyProduct
{
    config([
        'proxies.apis.iproyal_residential.enabled' => true,
        'proxies.apis.iproyal_residential.credentials.api_token' => 'test-only-token',
    ]);

    $test->seed(ProviderCatalogSeeder::class);

    $provider = Provider::query()->where('slug', 'iproyal')->firstOrFail();
    $provider->forceFill([
        'is_enabled' => true,
        'in_maintenance' => false,
        'health_status' => 'healthy',
        'commercial_approved_at' => now(),
    ])->save();
    $provider->accounts()->update(['status' => 'valid']);
    $provider->capabilities()->where('capability', 'proxy')->update(['is_enabled' => true]);

    Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
        'is_fiat' => true,
        'is_active' => true,
    ]);

    $product = ProxyProduct::query()->create([
        'provider_id' => $provider->getKey(),
        'provider_api' => 'iproyal_residential',
        'provider_sku' => 'residential-traffic',
        'name' => 'Residential traffic',
        'description' => 'Residential proxy traffic.',
        'proxy_type' => ProxyType::Residential,
        'pricing_model' => ProxyPricingModel::PerGb,
        'rotation_mode' => ProxyRotationMode::Rotating,
        'protocols' => ['http'],
        'auth_methods' => ['username_password'],
        'min_quantity' => '1.000',
        'max_quantity' => '10.000',
        'quantity_step' => '1.000',
        'bytes_per_gb' => 1000000000,
        'provider_cost' => '1.000000',
        'provider_currency' => 'USD',
        'sell_price' => '2.000000',
        'sell_currency' => 'USD',
        'stock_count' => 2,
        'requires_kyc' => false,
    ]);
    $product->review_status = ProxyOfferReviewStatus::PendingReview;
    $product->save();
    $product->forceFill([
        'review_status' => ProxyOfferReviewStatus::Approved,
        'resale_confirmed_at' => now(),
        'resale_reference' => 'verified-resale-agreement',
        'is_active' => true,
        'is_visible' => true,
    ])->save();

    return $product;
}

function openProxyCheckout(): void
{
    setProxyPurchaseSetting('services.proxies.enabled', true);
    setProxyPurchaseSetting('payments.checkout_enabled', true);
    setProxyPurchaseSetting('auth.email_verification_required', false);
    setProxyPurchaseSetting('tax.enabled', false);
}

function mockProxyPayments(): void
{
    $payments = Mockery::mock(OrderPaymentHandler::class);
    $payments->shouldReceive('isAvailable')->andReturn(true);
    $payments->shouldReceive('collect')->once();
    app()->instance(OrderPaymentHandler::class, $payments);
}

it('requires authentication and shows the gated empty catalogue', function (): void {
    $this->get(route('proxies.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('proxies.index'))
        ->assertOk()
        ->assertSee('Proxy services')
        ->assertSee('Ordering is paused')
        ->assertSee('No approved proxy offers available');
});

it('renders the proxy how-it-works modal with copy from configuration', function (): void {
    config([
        'proxies.copy.page.title' => 'Proxy title from configuration',
        'proxies.copy.how_it_works.title' => 'Proxy guide from configuration',
        'proxies.copy.how_it_works.steps.0.title' => 'Configured offer step',
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(ProxiesHub::class)
        ->assertSee('Proxy title from configuration')
        ->assertSee('Proxy guide from configuration')
        ->assertSee('Configured offer step')
        ->assertSee('proxy-how-it-works')
        ->assertDontSee('Safe proxy use');
});

it('shows only the switch to the other proxy view in the hero', function (): void {
    Livewire::actingAs(User::factory()->create())
        ->test(ProxiesHub::class)
        ->assertSeeHtml('wire:click="setTab(\'orders\')"')
        ->assertDontSeeHtml('wire:click="setTab(\'catalog\')"')
        ->call('setTab', 'orders')
        ->assertSeeHtml('wire:click="setTab(\'catalog\')"')
        ->assertDontSeeHtml('wire:click="setTab(\'orders\')"');
});

it('places one wallet order for an idempotent retry without calling the provider in the request', function (): void {
    Queue::fake();
    openProxyCheckout();
    mockProxyPayments();
    $product = prepareProxyPurchaseTest($this);
    $buyer = User::factory()->create(['email_verified_at' => now()]);

    $service = app(ProxyPurchaseService::class);
    $first = $service->purchase($buyer, (int) $product->getKey(), 'proxy-client-key-0001', '1', '2.00', '192.0.2.10');
    $second = $service->purchase($buyer, (int) $product->getKey(), 'proxy-client-key-0001', '1', '2.00', '192.0.2.10');

    expect($second->getKey())->toBe($first->getKey())
        ->and($first->traffic_quota_bytes)->toBe(1000000000)
        ->and($first->quoted_price)->toBe('2.000000');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('proxy_orders', 1);
    $this->assertDatabaseHas('proxy_products', ['id' => $product->getKey(), 'stock_count' => 1]);
    Queue::assertPushed(ProvisionProxyOrder::class, 1);
});

it('rejects a stale quote before collecting wallet payment', function (): void {
    Queue::fake();
    openProxyCheckout();
    $product = prepareProxyPurchaseTest($this);
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $payments = Mockery::mock(OrderPaymentHandler::class);
    $payments->shouldReceive('isAvailable')->andReturn(true);
    $payments->shouldNotReceive('collect');
    app()->instance(OrderPaymentHandler::class, $payments);

    expect(fn () => app(ProxyPurchaseService::class)->purchase(
        $buyer,
        (int) $product->getKey(),
        'proxy-client-key-0002',
        '1',
        '1.00',
        '192.0.2.11',
    ))->toThrow(ProxyPurchaseException::class, 'price changed');

    $this->assertDatabaseCount('orders', 0);
    Queue::assertNothingPushed();
});

it('requires valid identity verification for an offer that requires KYC', function (): void {
    openProxyCheckout();
    $product = prepareProxyPurchaseTest($this);
    $product->forceFill(['requires_kyc' => true])->save();
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $payments = Mockery::mock(OrderPaymentHandler::class);
    $payments->shouldReceive('isAvailable')->andReturn(true);
    $payments->shouldNotReceive('collect');
    app()->instance(OrderPaymentHandler::class, $payments);

    expect(fn () => app(ProxyPurchaseService::class)->purchase(
        $buyer,
        (int) $product->getKey(),
        'proxy-client-key-0003',
        '1',
        '2.00',
        '192.0.2.12',
    ))->toThrow(ProxyPurchaseException::class, 'identity verification');

    $this->assertDatabaseCount('orders', 0);
});

it('shows proxy offers only when they have a supported live adapter', function (): void {
    openProxyCheckout();
    $payments = Mockery::mock(OrderPaymentHandler::class);
    $payments->shouldReceive('isAvailable')->andReturn(true);
    app()->instance(OrderPaymentHandler::class, $payments);
    $buyer = User::factory()->create();
    $product = prepareProxyPurchaseTest($this);

    Livewire::actingAs($buyer)
        ->test(ProxiesHub::class)
        ->assertSee($product->name)
        ->assertSee('Choose offer')
        ->call('selectProduct', (int) $product->getKey())
        ->assertSet('selectedProductId', (int) $product->getKey())
        ->assertSee('Place order · Charge $2.00');
});

it('shows a proxy order detail page only to its owner', function (): void {
    Queue::fake();
    openProxyCheckout();
    mockProxyPayments();
    $product = prepareProxyPurchaseTest($this);
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $proxyOrder = app(ProxyPurchaseService::class)->purchase(
        $buyer,
        (int) $product->getKey(),
        'proxy-detail-client-key-01',
        '1',
        '2.00',
        '192.0.2.20',
    );
    $url = route('proxies.orders.show', ['reference' => $proxyOrder->reference]);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($buyer)->get($url)
        ->assertOk()
        ->assertSee($proxyOrder->reference)
        ->assertSee('Order summary');
    Livewire::actingAs($buyer)
        ->test(ProxiesHub::class)
        ->call('setTab', 'orders')
        ->assertSeeHtml('href="'.$url.'"')
        ->assertDontSeeHtml('href="'.$url.'" wire:navigate');
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
});

it('reveals proxy credentials from the detail page and records each reveal', function (): void {
    Queue::fake();
    openProxyCheckout();
    mockProxyPayments();
    $product = prepareProxyPurchaseTest($this);
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $proxyOrder = app(ProxyPurchaseService::class)->purchase(
        $buyer,
        (int) $product->getKey(),
        'proxy-detail-client-key-02',
        '1',
        '2.00',
        '192.0.2.21',
    );
    $proxyOrder->forceFill([
        'status' => ProxyOrderStatus::Active,
        'provisioned_at' => now(),
        'credentials_delivered_at' => now(),
        'starts_at' => now(),
        'expires_at' => now()->addDays(30),
    ])->save();
    $credential = $proxyOrder->credentials()->create([
        'label' => 'Primary connection',
        'protocol' => ProxyProtocol::Http,
        'host' => 'gateway.example.test',
        'port' => 12345,
        'credentials' => [
            'username' => 'proxy-test-user',
            'password' => 'proxy-test-password',
        ],
    ]);

    Livewire::actingAs($buyer)
        ->test(ProxiesHub::class)
        ->call('setTab', 'orders')
        ->assertSee(route('proxies.orders.show', ['reference' => $proxyOrder->reference]))
        ->assertDontSee('proxy-test-password')
        ->assertDontSee('gateway.example.test');

    $detail = Livewire::actingAs($buyer)
        ->test(ProxyOrderShow::class, ['reference' => $proxyOrder->reference])
        ->assertDontSee('proxy-test-password')
        ->call('revealCredential', (int) $credential->getKey())
        ->assertSee('proxy-test-user')
        ->assertSee('proxy-test-password');

    $this->assertDatabaseHas('proxy_credentials', [
        'id' => $credential->getKey(),
        'reveal_count' => 1,
    ]);
    $this->assertDatabaseHas('proxy_order_events', [
        'proxy_order_id' => $proxyOrder->getKey(),
        'event_type' => 'credentials_revealed',
    ]);

    $detail->call('hideCredentials')
        ->assertDontSee('proxy-test-password');
});
