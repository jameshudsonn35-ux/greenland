<?php

use App\Enums\GiftDeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Enums\WalletTransactionStatus;
use App\Livewire\Gifts\Index;
use App\Livewire\Gifts\MyOrders;
use App\Livewire\Gifts\SendGift;
use App\Models\City;
use App\Models\Country;
use App\Models\CurrencySetting;
use App\Models\Gift;
use App\Models\GiftCategory;
use App\Models\GiftOptionGroup;
use App\Models\GiftOptionValue;
use App\Models\Setting;
use App\Models\State;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Services\Gifts\GiftLocationCatalog;
use App\Services\Gifts\GiftOrderService;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Support\Marketplace\MoneyFormatter;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\GiftCatalogSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function configurePhysicalGiftCheckout(): void
{
    app(CurrencySeeder::class)->run();
    MoneyFormatter::forget();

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
            'group' => 'physical_gift_test',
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
        'enabled_for_seller_earnings' => true,
        'in_maintenance' => false,
    ])->save();

    Country::query()->create([
        'iso2' => 'US',
        'name' => 'United States',
        'is_active' => true,
        'allow_checkout' => true,
        'risk_level' => 'standard',
    ]);
}

/**
 * @return array{User, Gift, GiftOptionGroup, GiftOptionValue}
 */
function createPhysicalGiftFixture(string $balance = '100.00', array $giftOverrides = []): array
{
    configurePhysicalGiftCheckout();

    $category = GiftCategory::query()->create([
        'name' => 'Flowers',
        'slug' => 'flowers',
        'icon' => 'heart',
        'is_active' => true,
    ]);
    $gift = Gift::query()->create(array_merge([
        'gift_category_id' => $category->getKey(),
        'name' => 'Rose bouquet',
        'slug' => 'rose-bouquet',
        'sku' => 'ROSE-TEST',
        'short_description' => 'A fresh bouquet.',
        'currency_code' => 'USD',
        'price_minor' => 1000,
        'is_active' => true,
        'stock_quantity' => 2,
        'max_per_order' => 2,
        'delivery_fee_minor' => 500,
        'delivery_fee_per' => 'order',
        'delivery_min_days' => 2,
        'delivery_max_days' => 5,
        'delivery_countries' => ['US'],
    ], $giftOverrides));
    $group = GiftOptionGroup::query()->create([
        'gift_id' => $gift->getKey(),
        'name' => 'Wrapping',
        'type' => 'buttons',
        'is_required' => true,
    ]);
    $value = GiftOptionValue::query()->create([
        'gift_option_group_id' => $group->getKey(),
        'label' => 'Premium wrap',
        'price_delta_minor' => 200,
        'is_default' => true,
        'is_available' => true,
    ]);
    $buyer = User::factory()->create(['email_verified_at' => now()]);

    fundPhysicalGiftWallet($buyer, $balance);

    return [$buyer, $gift, $group, $value];
}

function fundPhysicalGiftWallet(User $user, string $amount): WalletAccount
{
    $account = WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => 'USD',
        'status' => 'active',
        'allow_negative' => false,
        'ledger_balance' => $amount,
        'version' => 0,
    ]);
    $transaction = WalletTransaction::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'type' => WalletEntryKind::Deposit->value,
        'status' => WalletTransactionStatus::Posted,
        'idempotency_key' => 'gift-test-funding:'.Str::uuid(),
        'user_id' => $user->getKey(),
        'currency_code' => 'USD',
        'gross' => $amount,
        'fee' => '0',
        'net' => $amount,
        'description' => 'Physical gift test funding',
        'posted_at' => now(),
    ]);
    WalletLedgerEntry::query()->forceCreate([
        'wallet_transaction_id' => $transaction->getKey(),
        'wallet_account_id' => $account->getKey(),
        'currency_code' => 'USD',
        'debit' => '0',
        'credit' => $amount,
        'entry_type' => WalletEntryKind::Deposit->value,
        'posted_at' => now(),
        'created_at' => now(),
    ]);

    return $account;
}

/**
 * @return array<string, string|null>
 */
function physicalGiftRecipient(string $countryCode = 'US'): array
{
    return [
        'recipient_name' => 'Jordan Recipient',
        'recipient_phone' => '+1 555 0100',
        'country_code' => $countryCode,
        'state' => 'California',
        'city' => 'San Francisco',
        'postal_code' => '94103',
        'address_line' => '42 Evergreen Terrace',
        'delivery_date' => null,
        'from_name' => 'Alex Sender',
        'card_message' => 'Thinking of you.',
        'instructions' => null,
    ];
}

/**
 * @return array<int, int>
 */
function physicalGiftSelection(GiftOptionGroup $group, GiftOptionValue $value): array
{
    return [(int) $group->getKey() => (int) $value->getKey()];
}

it('shows only purchasable gifts and supports search and category filters', function (): void {
    [$buyer, $gift] = createPhysicalGiftFixture();
    $hiddenGift = Gift::query()->create([
        'gift_category_id' => $gift->gift_category_id,
        'name' => 'Hidden bouquet',
        'slug' => 'hidden-bouquet',
        'currency_code' => 'USD',
        'price_minor' => 1000,
        'is_active' => false,
        'max_per_order' => 1,
        'delivery_fee_minor' => 0,
    ]);
    $outOfStockGift = Gift::query()->create([
        'gift_category_id' => $gift->gift_category_id,
        'name' => 'Sold out bouquet',
        'slug' => 'sold-out-bouquet',
        'currency_code' => 'USD',
        'price_minor' => 1000,
        'is_active' => true,
        'stock_quantity' => 0,
        'max_per_order' => 1,
        'delivery_fee_minor' => 0,
    ]);

    $this->actingAs($buyer)
        ->get(route('gift.index'))
        ->assertOk()
        ->assertSee('How it works')
        ->assertSee('How gifting works')
        ->assertSee('Rose bouquet')
        ->assertDontSee($hiddenGift->name)
        ->assertDontSee($outOfStockGift->name);

    Livewire::actingAs($buyer)
        ->test(Index::class)
        ->set('search', 'rose')
        ->assertSee('Rose bouquet')
        ->assertDontSee('Sold out bouquet')
        ->set('search', 'not found')
        ->assertDontSee('Rose bouquet');
});

it('opens the send-gift flow, validates the recipient, and reaches review', function (): void {
    [$buyer, $gift, $group, $value] = createPhysicalGiftFixture();

    Livewire::actingAs($buyer)
        ->test(SendGift::class)
        ->call('openGift', (int) $gift->getKey())
        ->assertSet('open', true)
        ->assertSet('selection.'.$group->getKey(), (int) $value->getKey())
        ->call('next')
        ->assertSet('step', 2)
        ->call('next')
        ->assertHasErrors(['recipient_name', 'recipient_phone', 'country_code', 'address_line'])
        ->assertSet('step', 2)
        ->set('recipient_name', 'Jordan Recipient')
        ->set('recipient_phone', '+1 555 0100')
        ->set('country_code', 'US')
        ->set('state', 'California')
        ->set('city', 'San Francisco')
        ->set('postal_code', '94103')
        ->set('address_line', '42 Evergreen Terrace')
        ->set('from_name', 'Alex Sender')
        ->set('card_message', 'Thinking of you.')
        ->call('next')
        ->assertSet('step', 3)
        ->assertSee('Rose bouquet');
});

it('uses geo files for gifting locations when checkout countries and location rows are unavailable', function (): void {
    [$buyer, $gift] = createPhysicalGiftFixture();
    Country::query()->where('iso2', 'US')->update(['allow_checkout' => false]);

    $locations = app(GiftLocationCatalog::class);
    $california = $locations->states('US')->firstWhere('name', 'California');

    expect($california)->not->toBeNull();

    $sanFrancisco = $locations->cities('US', $california['id'])->firstWhere('name', 'San Francisco');

    expect($sanFrancisco)->not->toBeNull();

    Livewire::actingAs($buyer)
        ->test(SendGift::class)
        ->call('openGift', (int) $gift->getKey())
        ->call('next')
        ->assertSet('step', 2)
        ->assertSee('United States')
        ->set('country_code', 'US')
        ->assertSee('California')
        ->set('stateId', $california['id'])
        ->assertSet('state', 'California')
        ->assertSee('San Francisco')
        ->set('cityId', $sanFrancisco['id'])
        ->assertSet('city', 'San Francisco')
        ->set('recipient_name', 'Jordan Recipient')
        ->set('recipient_phone', '+1 555 0100')
        ->set('address_line', '42 Evergreen Terrace')
        ->set('from_name', 'Alex Sender')
        ->call('next')
        ->assertSet('step', 3)
        ->assertSee('San Francisco');
});

it('prefers database states and cities when they are available for the selected country', function (): void {
    [$buyer, $gift] = createPhysicalGiftFixture();
    $country = Country::query()->where('iso2', 'US')->firstOrFail();
    $state = State::query()->create([
        'source_id' => 999001,
        'country_id' => $country->getKey(),
        'country_code' => 'US',
        'name' => 'Database State',
        'is_active' => true,
    ]);
    City::query()->create([
        'source_id' => 999002,
        'country_id' => $country->getKey(),
        'state_id' => $state->getKey(),
        'country_code' => 'US',
        'name' => 'Database City',
        'is_active' => true,
    ]);

    Livewire::actingAs($buyer)
        ->test(SendGift::class)
        ->call('openGift', (int) $gift->getKey())
        ->call('next')
        ->set('country_code', 'US')
        ->assertSee('Database State')
        ->assertDontSee('California')
        ->set('stateId', '999001')
        ->assertSee('Database City')
        ->assertDontSee('San Francisco');
});

it('places a wallet-paid gift order once and stores recipient details encrypted', function (): void {
    [$buyer, $gift, $group, $value] = createPhysicalGiftFixture();
    $service = app(GiftOrderService::class);
    $key = (string) Str::uuid();
    $selection = physicalGiftSelection($group, $value);
    $recipient = physicalGiftRecipient();

    $order = $service->place($buyer, (int) $gift->getKey(), 2, $selection, $recipient, $key);
    $replayed = $service->place($buyer, (int) $gift->getKey(), 2, $selection, $recipient, $key);
    $item = $order->items->sole();
    $delivery = $item->giftDelivery;

    expect($order->getKey())->toBe($replayed->getKey())
        ->and($order->status)->toBe(OrderStatus::Paid)
        ->and($order->subtotal)->toBe('24.00000000')
        ->and($order->fee_total)->toBe('5.00000000')
        ->and($order->total)->toBe('29.00000000')
        ->and($item->quantity)->toBe(2)
        ->and($delivery->address_ciphertext['recipient_name'])->toBe('Jordan Recipient')
        ->and($delivery->address_ciphertext['address_line'])->toBe('42 Evergreen Terrace')
        ->and($delivery->status)->toBe(GiftDeliveryStatus::Pending);
    expect(DB::table('gift_deliveries')->value('address_ciphertext'))->not->toContain('42 Evergreen Terrace');
    expect(DB::table('wallet_accounts')
        ->where('owner_id', $buyer->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->value('ledger_balance'))->toBe(71);
    expect(Gift::query()->findOrFail($gift->getKey())->stock_quantity)->toBe(0);

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('gift_deliveries', 1);
});

it('rejects unsupported destinations and insufficient wallet funds without creating orders', function (): void {
    [$buyer, $gift, $group, $value] = createPhysicalGiftFixture('1.00');
    Country::query()->create([
        'iso2' => 'CA',
        'name' => 'Canada',
        'is_active' => true,
        'allow_checkout' => true,
        'risk_level' => 'standard',
    ]);
    $service = app(GiftOrderService::class);
    $selection = physicalGiftSelection($group, $value);

    expect(fn () => $service->place(
        $buyer,
        (int) $gift->getKey(),
        1,
        $selection,
        physicalGiftRecipient('CA'),
        (string) Str::uuid(),
    ))->toThrow(ValidationException::class);

    expect(fn () => $service->place(
        $buyer,
        (int) $gift->getKey(),
        1,
        $selection,
        physicalGiftRecipient(),
        (string) Str::uuid(),
    ))->toThrow(CheckoutException::class, 'wallet balance');

    expect(DB::table('orders')->count())->toBe(0)
        ->and(DB::table('wallet_accounts')
            ->where('owner_id', $buyer->getKey())
            ->where('type', WalletAccountType::UserAvailable->value)
            ->value('ledger_balance'))->toBe(1)
        ->and(Gift::query()->findOrFail($gift->getKey())->stock_quantity)->toBe(2);
});

it('refunds a customer cancellation and restores reserved gift stock', function (): void {
    [$buyer, $gift, $group, $value] = createPhysicalGiftFixture();
    $service = app(GiftOrderService::class);
    $order = $service->place(
        $buyer,
        (int) $gift->getKey(),
        2,
        physicalGiftSelection($group, $value),
        physicalGiftRecipient(),
        (string) Str::uuid(),
    );

    $canceled = $service->cancel($buyer, (int) $order->getKey());

    expect($canceled->status)->toBe(OrderStatus::Refunded)
        ->and($canceled->items->sole()->giftDelivery->status)->toBe(GiftDeliveryStatus::Canceled)
        ->and($canceled->metadata['stock_restored'])->toBeTrue()
        ->and(Gift::query()->findOrFail($gift->getKey())->stock_quantity)->toBe(2);
    expect(DB::table('wallet_accounts')
        ->where('owner_id', $buyer->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->value('ledger_balance'))->toBe(100);
});

it('keeps gift order history and cancellation scoped to the buyer', function (): void {
    [$buyer, $gift, $group, $value] = createPhysicalGiftFixture();
    $otherBuyer = User::factory()->create(['email_verified_at' => now()]);
    fundPhysicalGiftWallet($otherBuyer, '100.00');
    $order = app(GiftOrderService::class)->place(
        $buyer,
        (int) $gift->getKey(),
        1,
        physicalGiftSelection($group, $value),
        physicalGiftRecipient(),
        (string) Str::uuid(),
    );

    Livewire::actingAs($otherBuyer)
        ->test(MyOrders::class)
        ->assertDontSee($order->order_number);

    expect(fn () => app(GiftOrderService::class)->cancel($otherBuyer, (int) $order->getKey()))
        ->toThrow(ModelNotFoundException::class);
});

it('seeds an idempotent image-backed gift catalogue', function (): void {
    Storage::fake('public');
    $data = require database_path('seeders/data/gifts.php');

    foreach ($data['categories'] as $category) {
        foreach ($category['gifts'] as $giftData) {
            Storage::disk('public')->put('gifts/'.$giftData['image'], 'cover image');

            foreach ($giftData['gallery'] ?? [] as $galleryImage) {
                Storage::disk('public')->put('gifts/'.$galleryImage['image'], 'gallery image');
            }
        }
    }

    $this->seed(GiftCatalogSeeder::class);
    $gift = Gift::query()->where('slug', 'sunflower-joy-bouquet')->firstOrFail();
    $gift->forceFill(['stock_quantity' => 17, 'sold_count' => 3])->save();
    $this->seed(GiftCatalogSeeder::class);

    $gift = Gift::query()->where('slug', 'sunflower-joy-bouquet')->firstOrFail();

    expect($gift->image_path)->toBe('gifts/flower.png')
        ->and($gift->currency_code)->toBe('USD')
        ->and($gift->price_minor)->toBe(3800)
        ->and($gift->is_active)->toBeTrue()
        ->and($gift->delivery_countries)->toBeNull()
        ->and($gift->stock_quantity)->toBe(17)
        ->and($gift->sold_count)->toBe(3)
        ->and($gift->images)->toHaveCount(1)
        ->and($gift->optionGroups)->toHaveCount(1)
        ->and($gift->optionGroups->first()->values)->toHaveCount(2);

    $this->assertDatabaseCount('gift_categories', 1);
    $this->assertDatabaseCount('gifts', 1);
    $this->assertDatabaseCount('gift_images', 1);
    $this->assertDatabaseCount('gift_option_groups', 1);
    $this->assertDatabaseCount('gift_option_values', 2);

    $buyer = User::factory()->create(['email_verified_at' => now()]);

    Livewire::actingAs($buyer)
        ->test(Index::class)
        ->assertSee('Sunflower Joy Bouquet')
        ->assertSee('gifts/flower.png');
});

it('fails rather than seeding a gift with a missing real image', function (): void {
    Storage::fake('public');

    expect(fn () => app(GiftCatalogSeeder::class)->run())
        ->toThrow(InvalidArgumentException::class, 'Required gift image [gifts/flower.png] was not found');

    $this->assertDatabaseCount('gift_categories', 0);
    $this->assertDatabaseCount('gifts', 0);
});

it('renders page and how-it-works copy from gifting config', function (): void {
    [$buyer] = createPhysicalGiftFixture();
    config([
        'gifting.copy.page.title' => 'A configurable gift heading',
        'gifting.copy.how_it_works.title' => 'Configurable how-to',
        'gifting.copy.how_it_works.steps' => [
            ['title' => 'Configurable first step', 'description' => 'Configurable step details.'],
        ],
    ]);

    Livewire::actingAs($buyer)
        ->test(Index::class)
        ->assertSee('A configurable gift heading')
        ->assertSee('Configurable how-to')
        ->assertSee('Configurable first step')
        ->assertSee('Configurable step details.');
});
