<?php

use App\Jobs\Boost\SubmitBoostOrder;
use App\Livewire\Boost\BoostNew;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\Boost\BoostCatalogSync;
use App\Services\Boost\BoostFulfilment;
use App\Services\Boost\BoostFundsException;
use App\Services\Boost\BoostOrderException;
use App\Services\Boost\BoostOrderService;
use App\Services\Boost\BoostOrderSync;
use App\Services\Boost\BoostPublisher;
use App\Services\Boost\Contracts\BoostFunds;
use App\Services\Boost\NullBoostFunds;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\ProviderCatalogSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\SocialMediaPlatformSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

final class BoostFlowFunds implements BoostFunds
{
    /** @var list<array<string, mixed>> */
    public static array $settled = [];

    public static ?BoostFundsException $failWith = null;

    public function isAvailable(): bool
    {
        return true;
    }

    public function available(User $user, string $currency): ?string
    {
        return '1000';
    }

    public function hold(Order $order, User $buyer): void
    {
        if (self::$failWith !== null) {
            throw self::$failWith;
        }

        DB::table('orders')->where('id', $order->getKey())->update(['status' => 'paid', 'payment_state' => 'paid', 'paid_at' => now()]);
    }

    public function settle(Order $order, string $charge, string $refund, string $reason): void
    {
        self::$settled[] = ['order' => $order->getKey(), 'charge' => $charge, 'refund' => $refund, 'reason' => $reason];
    }
}

final class BoostFlowPanel
{
    /** @var array<string, mixed> */
    public static array $handlers = [];

    /** @var list<string> */
    public static array $calls = [];

    public static function respond($request)
    {
        $action = (string) $request['action'];
        self::$calls[] = $action;
        $handler = self::$handlers[$action] ?? ['error' => 'No fake for '.$action];

        return $handler instanceof Closure ? $handler($request) : Http::response($handler);
    }

    public static function count(string $action): int
    {
        return count(array_filter(self::$calls, fn ($a) => $a === $action));
    }
}

function boostLive(): int
{
    app(BoostCatalogSync::class)->run('justanotherpanel');
    DB::table('providers')->where('slug', 'justanotherpanel')->update(['commercial_approved_at' => now()]);
    $id = (int) DB::table('provider_service_mappings')->value('id');
    $publisher = app(BoostPublisher::class);
    $service = $publisher->publish($id, 'instagram', 'followers', 'Instagram followers', '25')['service_id'];
    $publisher->markTested($id, true, 'Tested with a small real order.');
    $publisher->goLive($id, 'Approved after the pilot test.');

    return $service;
}

/** @return array{user: User, order: int, item: int, number: string} */
function boostPlace(int $serviceId, ?User $user = null, int $quantity = 1000): array
{
    $user ??= User::factory()->create();
    $service = app(BoostOrderService::class);
    $quote = $service->quote($serviceId, $quantity);
    $order = $service->place($user, $serviceId, $quantity, 'https://www.instagram.com/someone', (string) Str::uuid(), $quote->total, '203.0.113.9');

    return [
        'user' => $user,
        'order' => (int) $order->getKey(),
        'item' => (int) DB::table('order_items')->where('order_id', $order->getKey())->value('id'),
        'number' => (string) DB::table('orders')->where('id', $order->getKey())->value('order_number'),
    ];
}

function boostRow(string $table, int $id): object
{
    return DB::table($table)->where('id', $id)->first();
}

it('lets a buyer review a Boost service before confirming a charge', function () {
    $serviceId = boostLive();
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(BoostNew::class)
        ->call('selectPlatform', 'instagram')
        ->assertSee('What do you want to grow?')
        ->call('selectType', 'followers')
        ->assertSee('Instagram followers')
        ->call('selectService', $serviceId)
        ->set('link', 'https://www.instagram.com/someone')
        ->set('acknowledged', true)
        ->call('review')
        ->assertSet('confirming', true)
        ->assertSee('Confirm your order')
        ->call('cancelReview')
        ->assertSet('confirming', false);

    $this->assertDatabaseCount('orders', 0);
});

it('closes the confirmation modal and shows the error in the summary when placement fails', function () {
    $serviceId = boostLive();
    $user = User::factory()->create();
    $error = 'That link is not from the selected platform.';

    Livewire::actingAs($user)
        ->test(BoostNew::class)
        ->call('selectPlatform', 'instagram')
        ->call('selectType', 'followers')
        ->call('selectService', $serviceId)
        ->set('link', 'https://www.tiktok.com/@someone')
        ->set('acknowledged', true)
        ->call('review')
        ->assertSet('confirming', true)
        ->call('place')
        ->assertSet('confirming', false)
        ->assertSet('error', $error)
        ->assertDontSee('Confirm your order')
        ->assertSee($error);

    $this->assertDatabaseCount('orders', 0);
    Queue::assertNothingPushed();
});

beforeEach(function () {
    BoostFlowFunds::$settled = [];
    BoostFlowFunds::$failWith = null;
    BoostFlowPanel::$calls = [];
    BoostFlowPanel::$handlers = [
        'services' => [['service' => 7, 'name' => 'Instagram Followers', 'type' => 'Default', 'category' => 'Instagram', 'rate' => '0.90', 'min' => 100, 'max' => 10000, 'refill' => true, 'cancel' => true]],
        'balance' => ['balance' => '10', 'currency' => 'USD'],
        'add' => ['order' => 555],
    ];

    Storage::fake('public');
    $this->seed(CurrencySeeder::class);
    $this->seed(SettingSeeder::class);

    if (! DB::table('currencies')->where('code', 'USD')->exists()) {
        $this->markTestSkipped('USD is not in your CurrencySeeder.');
    }

    $this->seed(SocialMediaPlatformSeeder::class);
    $this->seed(ProviderCatalogSeeder::class);
    DB::table('settings')->whereIn('key', [
        'services.social_boost.enabled',
        'services.social_engagement.enabled',
        'boost.compliance_approved',
        'payments.checkout_enabled',
    ])->update(['value' => '1']);
    Setting::flush();

    config()->set('services_secrets.BOOST_JAP_API_URL', 'https://panel.test/api/v2');
    config()->set('services_secrets.BOOST_JAP_API_KEY', 'KEY');
    config()->set('boost.providers.justanotherpanel', ['currency' => 'USD', 'features' => ['refill' => true, 'cancel' => true, 'batch_status' => true]]);

    Http::fake(['panel.test/*' => fn ($request) => BoostFlowPanel::respond($request)]);
    app()->instance(BoostFunds::class, new BoostFlowFunds);
    Queue::fake();
});

it('places an order, holds the funds and queues exactly one submission', function () {
    $serviceId = boostLive();
    $placed = boostPlace($serviceId);
    $order = boostRow('orders', $placed['order']);
    $item = boostRow('order_items', $placed['item']);

    expect($order->payment_state)->toBe('paid')->and($order->status)->toBe('paid')
        ->and($item->target)->toBe('https://www.instagram.com/someone')->and((int) $item->quantity)->toBe(1000)
        ->and($item->product_id)->toBeNull()->and((int) $item->boost_service_id)->toBe($serviceId)
        ->and($item->fulfillment_mode)->toBe('provider_api');
    Queue::assertPushed(SubmitBoostOrder::class, 1);
});

it('refuses an order when the price changed or the link is wrong', function () {
    $product = boostLive();
    $service = app(BoostOrderService::class);
    $user = User::factory()->create();

    expect(fn () => $service->place($user, $product, 1000, 'https://www.instagram.com/someone', (string) Str::uuid(), '0.01', null))->toThrow(BoostOrderException::class, 'price changed')
        ->and(fn () => $service->place($user, $product, 1000, 'https://www.tiktok.com/@someone', (string) Str::uuid(), '1.13', null))->toThrow(BoostOrderException::class, 'not from the selected platform');
    expect(DB::table('orders')->count())->toBe(0);
});

it('refuses orders when the overall social engagement service is disabled', function () {
    $product = boostLive();
    $user = User::factory()->create();
    DB::table('settings')->where('key', 'services.social_engagement.enabled')->update(['value' => '0']);
    Setting::flush();

    expect(fn () => app(BoostOrderService::class)->place(
        $user,
        $product,
        1000,
        'https://www.instagram.com/someone',
        (string) Str::uuid(),
        '1.13',
        null,
    ))->toThrow(BoostOrderException::class, 'Social media boosting is not available yet.');

    expect(DB::table('orders')->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('refuses orders when the provider is not commercially ready', function (array $providerChanges) {
    $product = boostLive();
    $user = User::factory()->create();
    DB::table('providers')->where('slug', 'justanotherpanel')->update($providerChanges);

    expect(fn () => app(BoostOrderService::class)->place(
        $user,
        $product,
        1000,
        'https://www.instagram.com/someone',
        (string) Str::uuid(),
        '1.13',
        null,
    ))->toThrow(BoostOrderException::class, 'No fulfilment provider is available');

    expect(DB::table('orders')->count())->toBe(0);
    Queue::assertNothingPushed();
})->with([
    'written resale approval missing' => [['commercial_approved_at' => null]],
    'provider in maintenance' => [['in_maintenance' => true]],
    'provider unavailable' => [['health_status' => 'unavailable']],
]);

it('refuses orders when the provider API credentials are missing', function () {
    $product = boostLive();
    $user = User::factory()->create();
    config()->set('services_secrets.BOOST_JAP_API_KEY', '');

    expect(fn () => app(BoostOrderService::class)->place(
        $user,
        $product,
        1000,
        'https://www.instagram.com/someone',
        (string) Str::uuid(),
        '1.13',
        null,
    ))->toThrow(BoostOrderException::class, 'No fulfilment provider is available right now.');

    expect(DB::table('orders')->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('is idempotent: the same key never creates a second order', function () {
    $product = boostLive();
    $service = app(BoostOrderService::class);
    $user = User::factory()->create();
    $key = (string) Str::uuid();
    $args = [$user, $product, 1000, 'https://www.instagram.com/someone', $key, '1.13', null];

    $first = $service->place(...$args);
    $second = $service->place(...$args);

    expect($second->getKey())->toBe($first->getKey())->and(DB::table('orders')->count())->toBe(1);
    Queue::assertPushed(SubmitBoostOrder::class, 1);
});

it('cancels the order and sends nothing to the provider when the hold fails', function () {
    $product = boostLive();
    BoostFlowFunds::$failWith = BoostFundsException::insufficient();
    $service = app(BoostOrderService::class);

    expect(fn () => $service->place(User::factory()->create(), $product, 1000, 'https://www.instagram.com/someone', (string) Str::uuid(), '1.13', null))
        ->toThrow(BoostOrderException::class, 'Insufficient wallet balance');

    $order = DB::table('orders')->first();

    expect($order->status)->toBe('canceled')->and($order->payment_state)->toBe('unpaid');
    Queue::assertNothingPushed();
    expect(BoostFlowPanel::count('add'))->toBe(0);
});

it('stays closed when no real funds implementation is bound', function () {
    $product = boostLive();
    app()->instance(BoostFunds::class, new NullBoostFunds);

    expect(fn () => app(BoostOrderService::class)->place(User::factory()->create(), $product, 1000, 'https://www.instagram.com/someone', (string) Str::uuid(), '1.13', null))
        ->toThrow(BoostOrderException::class, 'Ordering is not open yet');
    expect(DB::table('orders')->count())->toBe(0);
});

it('submits to the provider once and records its order id', function () {
    $placed = boostPlace(boostLive());

    app(BoostFulfilment::class)->submit($placed['item']);
    app(BoostFulfilment::class)->submit($placed['item']);

    $attempt = DB::table('provider_order_attempts')->first();

    expect($attempt->state)->toBe('submitted')->and($attempt->provider_order_reference)->toBe('555')
        ->and(DB::table('provider_order_attempts')->count())->toBe(1)
        ->and(boostRow('orders', $placed['order'])->status)->toBe('in_progress')
        ->and(BoostFlowPanel::count('add'))->toBe(1);
});

it('refunds in full when the only provider rejects the order', function () {
    $placed = boostPlace(boostLive());
    BoostFlowPanel::$handlers['add'] = ['error' => 'Not enough funds on the panel'];

    app(BoostFulfilment::class)->submit($placed['item']);

    expect(DB::table('provider_order_attempts')->value('state'))->toBe('failed')
        ->and(BoostFlowFunds::$settled)->toHaveCount(1)
        ->and(BoostFlowFunds::$settled[0]['charge'])->toBe('0.00')->and(BoostFlowFunds::$settled[0]['refund'])->toBe('1.13')
        ->and(boostRow('orders', $placed['order'])->status)->toBe('refunded')
        ->and(boostRow('order_items', $placed['item'])->status)->toBe('canceled');
    expect(DB::table('notifications')->count())->toBeGreaterThan(0);
});

it('never retries or refunds when the outcome is unknown', function () {
    $placed = boostPlace(boostLive());
    BoostFlowPanel::$handlers['add'] = fn () => throw new ConnectionException('timed out');

    app(BoostFulfilment::class)->submit($placed['item']);
    app(BoostFulfilment::class)->submit($placed['item']);

    expect(DB::table('provider_order_attempts')->value('state'))->toBe('unknown')
        ->and(BoostFlowFunds::$settled)->toBeEmpty()
        ->and(boostRow('orders', $placed['order'])->status)->toBe('paid')
        ->and(BoostFlowPanel::count('add'))->toBe(1);
});

it('completes an order and settles the full charge when the provider reports it done', function () {
    $placed = boostPlace(boostLive());
    app(BoostFulfilment::class)->submit($placed['item']);
    BoostFlowPanel::$handlers['status'] = ['555' => ['status' => 'Completed', 'remains' => '0', 'charge' => '0.50', 'currency' => 'USD', 'start_count' => '10']];

    app(BoostOrderSync::class)->run();

    expect(BoostFlowFunds::$settled)->toHaveCount(1)
        ->and(BoostFlowFunds::$settled[0]['charge'])->toBe('1.13')->and(BoostFlowFunds::$settled[0]['refund'])->toBe('0.00')
        ->and(boostRow('orders', $placed['order'])->status)->toBe('completed')
        ->and(boostRow('order_items', $placed['item'])->status)->toBe('delivered')
        ->and(DB::table('provider_order_attempts')->value('state'))->toBe('fulfilled');

    app(BoostOrderSync::class)->run();

    expect(BoostFlowFunds::$settled)->toHaveCount(1); // settling twice is impossible
});

it('settles a partial delivery in proportion', function () {
    $placed = boostPlace(boostLive());
    app(BoostFulfilment::class)->submit($placed['item']);
    BoostFlowPanel::$handlers['status'] = ['555' => ['status' => 'Partial', 'remains' => '250', 'charge' => '0.30', 'currency' => 'USD']];

    app(BoostOrderSync::class)->run();

    expect(BoostFlowFunds::$settled[0]['charge'])->toBe('0.84')->and(BoostFlowFunds::$settled[0]['refund'])->toBe('0.29')
        ->and(boostRow('orders', $placed['order'])->status)->toBe('partially_refunded')
        ->and(boostRow('order_items', $placed['item'])->status)->toBe('partial')
        ->and(DB::table('provider_order_attempts')->value('state'))->toBe('partially_fulfilled');
});

it('sends a persistently unrecognised status to staff review without refunding', function () {
    $placed = boostPlace(boostLive());
    app(BoostFulfilment::class)->submit($placed['item']);
    BoostFlowPanel::$handlers['status'] = ['555' => ['status' => 'Weird']];

    for ($i = 0; $i < 5; $i++) {
        DB::table('provider_order_attempts')->update(['last_polled_at' => null]);
        app(BoostOrderSync::class)->run();
    }

    expect(DB::table('provider_order_attempts')->value('state'))->toBe('needs_review')
        ->and(BoostFlowFunds::$settled)->toBeEmpty()
        ->and(boostRow('orders', $placed['order'])->status)->toBe('in_progress');
});

it('flags an attempt stuck in queued and re-dispatches a lost submission', function () {
    $placed = boostPlace(boostLive());
    DB::table('orders')->where('id', $placed['order'])->update(['updated_at' => now()->subMinutes(5)]);

    app(BoostOrderSync::class)->run();

    Queue::assertPushed(SubmitBoostOrder::class, 2); // the original and the re-dispatch

    DB::table('provider_order_attempts')->insert([
        'order_item_id' => $placed['item'], 'provider_id' => DB::table('providers')->where('slug', 'justanotherpanel')->value('id'),
        'attempt_no' => 1, 'request_idempotency_key' => 'boost-stuck-1', 'state' => 'queued', 'created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10),
    ]);

    app(BoostOrderSync::class)->run();

    expect(DB::table('provider_order_attempts')->where('request_idempotency_key', 'boost-stuck-1')->value('state'))->toBe('unknown');
});

it('lets only the buyer cancel, and only through the provider', function () {
    $placed = boostPlace(boostLive());
    app(BoostFulfilment::class)->submit($placed['item']);
    BoostFlowPanel::$handlers['cancel'] = [['order' => 555, 'cancel' => 1]];
    $service = app(BoostOrderService::class);

    expect(fn () => $service->cancel(User::factory()->create(), $placed['number']))->toThrow(BoostOrderException::class, 'Order not found');

    $message = $service->cancel($placed['user'], $placed['number']);

    expect($message)->toContain('Cancellation requested')
        ->and(boostRow('order_items', $placed['item'])->options)->toContain('cancel_requested_at')
        ->and(fn () => $service->cancel($placed['user'], $placed['number']))->toThrow(BoostOrderException::class, 'already been requested');
});

it('allows one refill at a time within the guarantee window', function () {
    $placed = boostPlace(boostLive());
    app(BoostFulfilment::class)->submit($placed['item']);
    BoostFlowPanel::$handlers['status'] = ['555' => ['status' => 'Completed', 'remains' => '0']];
    app(BoostOrderSync::class)->run();
    BoostFlowPanel::$handlers['refill'] = ['refill' => 'R1'];
    $service = app(BoostOrderService::class);

    expect($service->refill($placed['user'], $placed['number']))->toContain('Refill requested')
        ->and(fn () => $service->refill($placed['user'], $placed['number']))->toThrow(BoostOrderException::class, 'already in progress')
        ->and(fn () => $service->refill(User::factory()->create(), $placed['number']))->toThrow(BoostOrderException::class, 'Order not found');
});
