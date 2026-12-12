<?php

use App\Enums\PremiumOrderStatus;
use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Enums\WalletTransactionStatus;
use App\Livewire\Premium\Checkout;
use App\Livewire\Premium\Index;
use App\Models\CurrencySetting;
use App\Models\OrderItem;
use App\Models\PremiumCategory;
use App\Models\PremiumPlan;
use App\Models\PremiumService;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Notifications\PremiumOrderNotification;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Premium\PremiumOrderService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\PremiumCatalogSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

function configurePremiumSubscriptionCheckout(): void
{
    app(CurrencySeeder::class)->run();

    foreach ([
        'payments.checkout_enabled' => [SettingType::Boolean, true],
        'payments.wallet_enabled' => [SettingType::Boolean, true],
        'orders.protection_enabled' => [SettingType::Boolean, true],
        'orders.protection_mechanism' => [SettingType::Select, 'internal_restricted'],
    ] as $key => [$type, $value]) {
        $setting = Setting::query()->firstOrNew(['key' => $key]);
        $setting->forceFill([
            'value' => $type->serialize($value),
            'type' => $type,
            'group' => 'premium_test',
            'label' => $key,
            'is_public' => false,
            'is_sensitive' => true,
            'is_locked' => false,
            'default_value' => $type->serialize($value),
        ])->save();
    }

    CurrencySetting::query()->where('currency_code', 'USD')->firstOrFail()->forceFill([
        'enabled_for_checkout' => true,
        'enabled_for_refunds' => true,
        'in_maintenance' => false,
    ])->save();
}

/**
 * @return array{User, PremiumPlan}
 */
function createPremiumSubscriptionFixture(string $balance = '100.00'): array
{
    configurePremiumSubscriptionCheckout();

    $category = PremiumCategory::query()->create([
        'name' => 'Entertainment',
        'slug' => 'entertainment',
        'media_type' => 'icon',
        'icon' => 'users',
        'is_active' => true,
    ]);
    $service = PremiumService::query()->create([
        'premium_category_id' => $category->getKey(),
        'name' => 'Stream Plus',
        'slug' => 'stream-plus',
        'code' => 'STREAM_PLUS',
        'media_type' => 'icon',
        'icon' => 'at-symbol',
        'short_description' => 'A premium streaming plan.',
        'fulfillment_method' => 'manual_fulfillment',
        'is_active' => true,
        'is_featured' => true,
    ]);
    $plan = PremiumPlan::query()->create([
        'premium_service_id' => $service->getKey(),
        'name' => 'One month',
        'code' => 'MONTH_1',
        'duration_value' => 1,
        'duration_unit' => 'month',
        'duration_label' => '1 month',
        'currency_code' => 'USD',
        'price' => '10.00',
        'service_fee' => '1.00',
        'recipient_fields' => [
            ['key' => 'username', 'label' => 'Account username', 'type' => 'username', 'required' => true, 'primary' => true],
        ],
        'supported_regions' => ['US'],
        'estimated_fulfillment_minutes' => 60,
        'max_quantity' => 3,
        'is_active' => true,
    ]);
    $user = User::factory()->create(['email_verified_at' => now()]);

    $account = WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => 'USD',
        'status' => 'active',
        'allow_negative' => false,
        'ledger_balance' => $balance,
        'version' => 0,
    ]);
    $transaction = WalletTransaction::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'type' => WalletEntryKind::Deposit->value,
        'status' => WalletTransactionStatus::Posted,
        'idempotency_key' => 'premium-test-funding:'.Str::uuid(),
        'user_id' => $user->getKey(),
        'currency_code' => 'USD',
        'gross' => $balance,
        'fee' => '0',
        'net' => $balance,
        'description' => 'Premium test funding',
        'posted_at' => now(),
    ]);
    WalletLedgerEntry::query()->forceCreate([
        'wallet_transaction_id' => $transaction->getKey(),
        'wallet_account_id' => $account->getKey(),
        'currency_code' => 'USD',
        'debit' => '0',
        'credit' => $balance,
        'entry_type' => WalletEntryKind::Deposit->value,
        'posted_at' => now(),
        'created_at' => now(),
    ]);

    return [$user, $plan];
}

it('places a wallet-paid premium order once and stores recipient details encrypted', function (): void {
    [$buyer, $plan] = createPremiumSubscriptionFixture();
    Storage::fake('public');
    Storage::disk('public')->put('social/stream.png', 'fake image contents');
    $plan->service->forceFill(['image' => 'social/stream.png'])->save();

    Notification::fake();
    $key = (string) Str::uuid();
    $input = ['recipient' => ['username' => 'greenland_user'], 'region' => 'US'];
    $service = app(PremiumOrderService::class);

    $order = $service->place($buyer, (int) $plan->getKey(), 2, $input, true, $key);
    $replayed = $service->place($buyer, (int) $plan->getKey(), 2, $input, true, $key);

    expect($order->getKey())->toBe($replayed->getKey());
    expect($order->status)->toBe(PremiumOrderStatus::Queued);
    expect($order->recipient_ciphertext)->toBe(['values' => ['username' => 'greenland_user']]);
    expect($order->orderItem->image_snapshot)->toBe('social/stream.png')
        ->and($order->orderItem->icon_snapshot)->toBe('at-symbol')
        ->and($order->orderItem->displayMedia()['type'])->toBe('image');
    Livewire::actingAs($buyer)
        ->test(\App\Livewire\Premium\Orders::class)
        ->assertSee('storage/social/stream.png');
    expect(DB::table('orders')->where('id', $order->orderItem->order->getKey())->value('total'))->toBe(22);
    expect(DB::table('wallet_accounts')->where('owner_id', $buyer->getKey())->where('type', WalletAccountType::UserAvailable->value)->value('ledger_balance'))->toBe(78);
    expect(DB::table('premium_orders')->value('recipient_ciphertext'))->not->toContain('greenland_user');
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('premium_orders', 1);

    Notification::assertSentToTimes($buyer, PremiumOrderNotification::class, 1);
});

it('does not create or charge an order when the wallet balance is insufficient', function (): void {
    [$buyer, $plan] = createPremiumSubscriptionFixture('1.00');
    $service = app(PremiumOrderService::class);

    expect(fn () => $service->place(
        $buyer,
        (int) $plan->getKey(),
        2,
        ['recipient' => ['username' => 'greenland_user'], 'region' => 'US'],
        true,
        (string) Str::uuid(),
    ))->toThrow(CheckoutException::class, 'wallet balance');

    expect(DB::table('orders')->count())->toBe(0);
    expect(DB::table('premium_orders')->count())->toBe(0);
    expect(DB::table('wallet_accounts')->where('owner_id', $buyer->getKey())->where('type', WalletAccountType::UserAvailable->value)->value('ledger_balance'))->toBe(1);
});

it('seeds the premium catalogue idempotently with purchasable plans', function (): void {
    Storage::fake('public');
    foreach (['X-icon.png', 'snapchat.png', 'telegram.png', 'discord.svg', 'linkedin.png'] as $logo) {
        Storage::disk('public')->put('social/'.$logo, 'fake image contents');
    }

    $this->seed(PremiumCatalogSeeder::class);

    $category = PremiumCategory::query()->where('slug', 'social-media')->firstOrFail();
    $service = PremiumService::query()->where('code', 'x_premium')->firstOrFail();
    $plan = PremiumPlan::query()
        ->where('premium_service_id', $service->getKey())
        ->where('code', 'm1')
        ->firstOrFail();
    $expectedImages = [
        'x_premium' => 'social/X-icon.png',
        'snapchat_plus' => 'social/snapchat.png',
        'telegram_premium' => 'social/telegram.png',
        'discord_nitro' => 'social/discord.svg',
        'linkedin_premium' => 'social/linkedin.png',
    ];
    $services = PremiumService::query()->whereIn('code', array_keys($expectedImages))->get()->keyBy('code');

    expect($category->icon)->toBe('users')
        ->and($service->icon)->toBe('at-symbol')
        ->and($service->media_type)->toBe('image')
        ->and($service->image)->toBe('social/X-icon.png')
        ->and($service->image_alt)->toBe('X Premium logo')
        ->and($service->color)->toBe('#111827')
        ->and($service->description)->toContain('your own account')
        ->and($plan->price)->toBe('9.00000000')
        ->and($service->is_active)->toBeTrue()
        ->and($plan->is_active)->toBeTrue()
        ->and($plan->isPurchasable())->toBeTrue();

    foreach ($expectedImages as $code => $image) {
        expect($services->get($code)?->image)->toBe($image)
            ->and($services->get($code)?->media_type)->toBe('image');
    }

    $this->seed(PremiumCatalogSeeder::class);

    $this->assertDatabaseCount('premium_categories', 3);
    $this->assertDatabaseCount('premium_services', 5);
    $this->assertDatabaseCount('premium_plans', 12);
});

it('uses an available premium service image and falls back to its icon when the file is missing', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('social/X-icon.png', 'fake image contents');

    $service = new PremiumService([
        'name' => 'X Premium',
        'media_type' => 'icon',
        'image' => 'social/X-icon.png',
        'icon' => 'at-symbol',
    ]);

    $display = $service->displayMedia();

    expect($display['type'])->toBe('image')
        ->and($display['url'])->toContain('social/X-icon.png');

    Storage::disk('public')->delete('social/X-icon.png');

    $display = $service->displayMedia();

    expect($display['type'])->toBe('icon')
        ->and($display['icon'])->toBe('at-symbol')
        ->and($display['url'])->toBeNull();
});

it('uses order item snapshot images when available and falls back to the saved icon', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('social/X-icon.png', 'fake image contents');

    $orderItem = new OrderItem([
        'image_snapshot' => 'social/X-icon.png',
        'icon_snapshot' => 'at-symbol',
    ]);

    $display = $orderItem->displayMedia();

    expect($display['type'])->toBe('image')
        ->and($display['url'])->toContain('social/X-icon.png');

    Storage::disk('public')->delete('social/X-icon.png');

    $display = $orderItem->displayMedia();

    expect($display['type'])->toBe('icon')
        ->and($display['icon'])->toBe('at-symbol')
        ->and($display['url'])->toBeNull();
});

it('shows only purchasable subscription services on the authenticated page', function (): void {
    [$buyer] = createPremiumSubscriptionFixture();
    PremiumService::query()->create([
        'premium_category_id' => PremiumCategory::query()->value('id'),
        'name' => 'Unavailable service',
        'slug' => 'unavailable-service',
        'code' => 'UNAVAILABLE',
        'short_description' => 'This service has no purchasable plan.',
        'fulfillment_method' => 'manual_fulfillment',
        'is_active' => true,
    ]);

    $this->get(route('premium'))->assertRedirect(route('login'));

    $this->actingAs($buyer)->get(route('premium'))
        ->assertOk()
        ->assertSee('Stream Plus')
        ->assertSee('Popular right now')
        ->assertSee('How it works')
        ->assertSee(config('premium.copy.how_it_works.safety'))
        ->assertDontSee('Unavailable service');

    Livewire::actingAs($buyer)
        ->test(Index::class)
        ->call('setTab', 'orders')
        ->assertSet('activeTab', 'orders')
        ->assertSee(config('premium.copy.orders.empty_title'));
});

it('opens checkout with a purchasable service and its available plan', function (): void {
    [$buyer, $plan] = createPremiumSubscriptionFixture();
    $service = PremiumService::query()->findOrFail($plan->premium_service_id);

    Livewire::actingAs($buyer)
        ->test(Checkout::class)
        ->dispatch('open-premium', serviceId: $service->getKey())
        ->assertSet('open', true)
        ->assertSet('serviceId', $service->getKey())
        ->assertSet('planId', $plan->getKey())
        ->assertSee('Choose how long it should last')
        ->call('next')
        ->assertSet('step', 2)
        ->assertSee(config('premium.copy.checkout.account_heading'))
        ->assertSee('Account username');
});

it('renders premium storefront and modal text from configuration', function (): void {
    [$buyer] = createPremiumSubscriptionFixture();
    config([
        'premium.copy.catalog.headline' => 'My configurable subscription headline',
        'premium.copy.how_it_works.steps.0.description' => 'My configurable explanation of choosing a plan.',
    ]);

    $this->actingAs($buyer)->get(route('premium'))
        ->assertOk()
        ->assertSeeText('My configurable subscription headline')
        ->assertSeeText('My configurable explanation of choosing a plan.');
});
