<?php

use App\Enums\GiftCardOfferStatus;
use App\Enums\GiftCardOfferType;
use App\Enums\GiftCardType;
use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletTransactionStatus;
use App\Exceptions\GiftCardTradeException;
use App\Livewire\GiftCards\Marketplace;
use App\Livewire\GiftCards\MerchantOrders;
use App\Livewire\GiftCards\MerchantProfile;
use App\Models\CurrencySetting;
use App\Models\GiftCardBrand;
use App\Models\GiftCardOffer;
use App\Models\GiftCardOrder;
use App\Models\KycLevel;
use App\Models\KycVerification;
use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Notifications\GiftCardOrderNotification;
use App\Notifications\MarketplaceOrderCanceledByBuyer;
use App\Notifications\MarketplaceOrderRefunded;
use App\Services\GiftCards\GiftCardOfferService;
use App\Services\GiftCards\GiftCardOrderService;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Support\Marketplace\MoneyFormatter;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

function configureGiftCardTestCheckout(): void
{
    $settings = [
        'payments.checkout_enabled' => [SettingType::Boolean, true],
        'payments.wallet_enabled' => [SettingType::Boolean, true],
        'orders.protection_enabled' => [SettingType::Boolean, true],
        'orders.protection_mechanism' => [SettingType::Select, 'internal_restricted'],
        'fees.buyer_service_fee_percent' => [SettingType::Decimal, '10'],
        'fees.platform_commission_percent' => [SettingType::Decimal, '10'],
        'fees.rounding_mode' => [SettingType::Select, 'half_up'],
    ];

    foreach ($settings as $key => [$type, $value]) {
        $setting = Setting::query()->firstOrNew(['key' => $key]);
        $setting->forceFill([
            'value' => $type->serialize($value),
            'type' => $type,
            'group' => 'gift_card_test',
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
}

/**
 * @return array{User, User, GiftCardBrand, GiftCardOffer}
 */
function createGiftCardTradeFixture(): array
{
    app(CurrencySeeder::class)->run();
    configureGiftCardTestCheckout();
    MoneyFormatter::forget();

    $seller = User::factory()->create(['email_verified_at' => now()]);
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $brand = GiftCardBrand::query()->create([
        'code' => 'TEST_CARD',
        'name' => 'Test Card',
        'slug' => 'test-card',
        'category' => 'retail',
        'media_type' => 'none',
        'supported_types' => ['ecode', 'digital', 'physical'],
        'is_active' => true,
    ]);
    $offer = GiftCardOffer::query()->create([
        'user_id' => $seller->getKey(),
        'gift_card_brand_id' => $brand->getKey(),
        'type' => GiftCardOfferType::Sell,
        'card_type' => GiftCardType::Ecode,
        'card_currency' => 'USD',
        'pay_currency' => 'USD',
        'rate' => '1.50000000',
        'total_amount' => '100.000000000000000000',
        'available_amount' => '100.000000000000000000',
        'reserved_amount' => '0',
        'sold_amount' => '0',
        'min_amount' => '5.000000000000000000',
        'max_amount' => '100.000000000000000000',
        'status' => GiftCardOfferStatus::Active,
    ]);

    return [$buyer, $seller, $brand, $offer];
}

function bindGiftCardPaymentHandler(): void
{
    $handler = Mockery::mock(OrderPaymentHandler::class);
    $handler->shouldReceive('isAvailable')->andReturn(true);
    $handler->shouldReceive('collect')->andReturnUsing(function (Order $order): void {
        $order->forceFill([
            'status' => OrderStatus::Paid,
            'payment_state' => 'paid',
            'paid_at' => now(),
        ])->save();
    });

    app()->instance(OrderPaymentHandler::class, $handler);
}

function createGiftCardBusinessWorkspace(User $seller): void
{
    app(SellerPlanSeeder::class)->run();
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->firstOrFail();

    SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => SellerPlanSubscriptionStatus::Active,
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => '10.00000000',
        'commission_rate_snapshot' => $plan->commission_rate,
        'plan_version' => (int) $plan->getAttribute('version'),
        'current_period_start' => now()->subDay(),
        'current_period_end' => now()->addMonth(),
    ]);

    $seller->sellerProfile()->create([
        'store_name' => 'Gift Card Business',
        'slug' => 'gift-card-business-'.$seller->getKey(),
    ]);
}

function fundGiftCardWallet(User $user, string $amount): WalletAccount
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
        'type' => 'deposit',
        'status' => WalletTransactionStatus::Posted,
        'idempotency_key' => 'gift-card-test-funding:'.Str::uuid(),
        'user_id' => $user->getKey(),
        'currency_code' => 'USD',
        'gross' => $amount,
        'fee' => '0',
        'net' => $amount,
        'description' => 'Gift-card test wallet funding',
        'posted_at' => now(),
    ]);
    WalletLedgerEntry::query()->forceCreate([
        'wallet_transaction_id' => $transaction->getKey(),
        'wallet_account_id' => $account->getKey(),
        'currency_code' => 'USD',
        'debit' => '0',
        'credit' => $amount,
        'entry_type' => 'deposit',
        'posted_at' => now(),
        'created_at' => now(),
    ]);

    return $account;
}

it('renders the public gift-card marketplace', function (): void {
    [, $seller] = createGiftCardTradeFixture();
    $this->withoutVite();

    $this->get(route('giftcards.marketplace'))
        ->assertOk()
        ->assertSee('Greenland gift card marketplace')
        ->assertSee('Test Card')
        ->assertSee($seller->name)
        ->assertSee(route('giftcards.help'));
});

it('provides business offer and seller-order pages that lead into secure delivery', function (): void {
    [$buyer, $seller, $brand, $offer] = createGiftCardTradeFixture();
    createGiftCardBusinessWorkspace($seller);
    bindGiftCardPaymentHandler();
    Notification::fake();
    $this->withoutVite();

    $this->actingAs($seller)
        ->get(route('giftcards.merchant-offers'))
        ->assertOk()
        ->assertSee('Sell gift cards')
        ->assertSee(route('seller.giftcards.orders'), false);

    $orders = app(GiftCardOrderService::class);
    $sellerOrder = $orders->purchase(
        $buyer,
        $offer->public_id,
        '10.00',
        (string) Str::uuid(),
        '127.0.0.1',
    );

    $otherSeller = User::factory()->create(['email_verified_at' => now()]);
    $otherOffer = GiftCardOffer::query()->create([
        'user_id' => $otherSeller->getKey(),
        'gift_card_brand_id' => $brand->getKey(),
        'type' => GiftCardOfferType::Sell,
        'card_type' => GiftCardType::Ecode,
        'card_currency' => 'USD',
        'pay_currency' => 'USD',
        'rate' => '1.50000000',
        'total_amount' => '100.000000000000000000',
        'available_amount' => '100.000000000000000000',
        'reserved_amount' => '0',
        'sold_amount' => '0',
        'min_amount' => '5.000000000000000000',
        'max_amount' => '100.000000000000000000',
        'status' => GiftCardOfferStatus::Active,
    ]);
    $otherOrder = $orders->purchase(
        $buyer,
        $otherOffer->public_id,
        '10.00',
        (string) Str::uuid(),
        '127.0.0.1',
    );
    $sellerOrderRecord = $sellerOrder->orderItem->order;
    $otherOrderRecord = $otherOrder->orderItem->order;

    $this->actingAs($seller)
        ->get(route('seller.giftcards.orders'))
        ->assertOk()
        ->assertSee('Gift-card order desk')
        ->assertSee($sellerOrderRecord->order_number)
        ->assertDontSee($otherOrderRecord->order_number)
        ->assertSee('Deliver card');

    Livewire::actingAs($seller)
        ->test(MerchantOrders::class)
        ->call('filterStatus', 'awaiting_delivery')
        ->assertSee($sellerOrderRecord->order_number)
        ->assertDontSee($otherOrderRecord->order_number)
        ->call('filterStatus', 'invalid')
        ->assertSet('status', 'all');

    $this->get(route('giftcards.order.show', ['uuid' => $sellerOrderRecord->uuid]))
        ->assertOk()
        ->assertSee('Deliver the gift card')
        ->assertSee($seller->name)
        ->assertSee(route('seller.giftcards.orders'), false);

    $this->post(route('giftcards.order.deliver', ['uuid' => $sellerOrderRecord->uuid]), [
        'code' => 'GC-BUSINESS-DELIVERY',
    ])->assertRedirect(route('giftcards.order.show', ['uuid' => $sellerOrderRecord->uuid]));

    $this->get(route('seller.giftcards.orders'))
        ->assertOk()
        ->assertSee($sellerOrderRecord->order_number)
        ->assertSee('Card delivered');
});

it('opens the purchase dialog with an amount formatted to the card currency precision', function (): void {
    [, , , $offer] = createGiftCardTradeFixture();

    Livewire::test(Marketplace::class)
        ->call('openBuy', $offer->public_id)
        ->assertSet('purchaseAmount', '5.00');
});

it('formats the card amount and renders the cancellation form for a paid order', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    bindGiftCardPaymentHandler();
    Notification::fake();

    $giftCardOrder = app(GiftCardOrderService::class)->purchase(
        $buyer,
        $offer->public_id,
        '10.00',
        (string) Str::uuid(),
        '127.0.0.1',
    );
    $order = $giftCardOrder->orderItem->order;

    $this->actingAs($seller)
        ->get(route('giftcards.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSee('$10.00')
        ->assertSee('Cancel this order')
        ->assertSee('Cancel order')
        ->assertSee('Confirm cancellation and refund')
        ->assertSee('aria-labelledby="gift-card-cancel-title"', false)
        ->assertSee('Cancellation reason')
        ->assertSee('Unable to fulfill this order');
});

it('formats order history amounts and gives refunded orders an informational status tone', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    fundGiftCardWallet($buyer, '100.00');
    Notification::fake();

    $giftCardOrder = app(GiftCardOrderService::class)->purchase(
        $buyer,
        $offer->public_id,
        '25.00',
        (string) Str::uuid(),
        '127.0.0.1',
    );
    $order = $giftCardOrder->orderItem->order;
    app(GiftCardOrderService::class)->cancel($seller, $order->uuid, 'Unable to fulfil this order');

    $this->actingAs($buyer)
        ->get(route('giftcards.orders'))
        ->assertOk()
        ->assertSee('$25.00')
        ->assertDontSee('25.000000000000000000')
        ->assertSee('bg-info-soft text-info-ink', false)
        ->assertSee('Refunded');
});

it('notifies the seller when a gift-card order is placed', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    bindGiftCardPaymentHandler();
    Notification::fake();

    $giftCardOrder = app(GiftCardOrderService::class)->purchase(
        $buyer,
        $offer->public_id,
        '10.00',
        (string) Str::uuid(),
        '127.0.0.1',
    );
    $order = $giftCardOrder->orderItem->order;

    Notification::assertSentTo($seller, GiftCardOrderNotification::class, fn (GiftCardOrderNotification $notification): bool => $notification->orderUuid === $order->uuid
        && $notification->title === 'New gift-card order'
        && str_contains($notification->body, $order->order_number));
});

it('opens the brand and currency filters in searchable selection dialogs', function (): void {
    [, , $brand, $offer] = createGiftCardTradeFixture();
    $brand->forceFill([
        'media_type' => 'image',
        'image' => 'gift-card-brands/test-card.svg',
        'image_alt' => 'Test Card logo',
    ])->save();
    $offer->delete();

    Livewire::test(Marketplace::class)
        ->call('openPicker', 'brand')
        ->assertSet('picker', 'brand')
        ->assertSee('Choose a gift-card brand')
        ->assertSee('Test Card')
        ->set('pickerSearch', 'missing')
        ->assertDontSee('Test Card')
        ->set('pickerSearch', '')
        ->call('selectPickerOption', 'missing-brand')
        ->assertSet('brandSlug', '')
        ->assertSet('picker', 'brand')
        ->call('selectPickerOption', 'test-card')
        ->assertSet('brandSlug', 'test-card')
        ->assertSee('gift-card-brands/test-card.svg')
        ->assertSet('picker', '')
        ->call('openPicker', 'currency')
        ->assertSee('Choose a card currency')
        ->assertSee('USD')
        ->assertSee('fi fi-us', false)
        ->assertSee('fi fi-eu', false)
        ->set('pickerSearch', 'USD')
        ->assertDontSee('EUR')
        ->set('pickerSearch', '')
        ->call('selectPickerOption', 'XXX')
        ->assertSet('cardCurrency', '')
        ->assertSet('picker', 'currency')
        ->call('selectPickerOption', 'USD')
        ->assertSet('cardCurrency', 'USD')
        ->assertSee('fi fi-us', false)
        ->assertSet('picker', '');
});

it('renders gift-card safety and how-it-works copy from configuration', function (): void {
    config([
        'giftcards.market.safety_notice.title' => 'Configured gift-card safety title',
        'giftcards.market.safety_notice.message' => 'Configured marketplace safety notice.',
        'giftcards.safety' => ['Configured gift-card safety tip.'],
        'giftcards.help.hero_description' => 'Configured gift-card help introduction.',
        'giftcards.steps.0.1' => 'Configured gift-card buying step.',
    ]);
    $this->withoutVite();

    $this->get(route('giftcards.marketplace'))
        ->assertOk()
        ->assertSee('Safety tips')
        ->assertSee('role="dialog"', false)
        ->assertSee('Configured gift-card safety title')
        ->assertSee('Configured marketplace safety notice.')
        ->assertSee('Configured gift-card safety tip.');

    $this->get(route('giftcards.help'))
        ->assertOk()
        ->assertSee('Configured gift-card help introduction')
        ->assertSee('Configured gift-card buying step.')
        ->assertSee('aria-controls="gift-card-help-safety-modal"', false)
        ->assertSee('Configured gift-card safety tip.');
});

it('does not allow a seller without an active paid gift-card listing plan to publish offers', function (): void {
    $seller = User::factory()->create(['email_verified_at' => now()]);

    expect(fn () => app(GiftCardOfferService::class)->create($seller, [
        'brand_slug' => 'test-card',
        'card_type' => 'ecode',
        'card_currency' => 'USD',
        'card_region' => null,
        'pay_currency' => 'USD',
        'rate' => '1.00',
        'amount' => '50.00',
        'min_amount' => null,
        'max_amount' => null,
        'payment_window_minutes' => 30,
        'terms' => null,
        'auto_reply' => null,
        'requires_verified_counterparty' => false,
    ]))->toThrow(GiftCardTradeException::class, 'active paid seller subscription');

    $this->assertDatabaseCount('gift_card_offers', 0);
});

it('requires identity verification for paid sellers before publishing or resuming gift-card offers', function (): void {
    [, $seller, , $offer] = createGiftCardTradeFixture();
    createGiftCardBusinessWorkspace($seller);
    bindGiftCardPaymentHandler();
    $this->withoutVite();

    $this->actingAs($seller)
        ->get(route('giftcards.merchant-offers'))
        ->assertOk()
        ->assertSee('Identity verification required')
        ->assertDontSee('A paid seller plan is required')
        ->assertDontSee('Create a sell offer');

    $service = app(GiftCardOfferService::class);
    $offerData = [
        'brand_slug' => 'test-card',
        'card_type' => 'ecode',
        'card_currency' => 'USD',
        'card_region' => null,
        'pay_currency' => 'USD',
        'rate' => '1.00',
        'amount' => '50.00',
        'min_amount' => null,
        'max_amount' => null,
        'payment_window_minutes' => 30,
        'terms' => null,
        'auto_reply' => null,
        'requires_verified_counterparty' => false,
    ];

    expect(fn () => $service->create($seller, $offerData))
        ->toThrow(GiftCardTradeException::class, 'Complete identity verification');

    $service->setStatus($seller, (int) $offer->getKey(), 'paused');

    expect(fn () => $service->setStatus($seller, (int) $offer->getKey(), 'active'))
        ->toThrow(GiftCardTradeException::class, 'Complete identity verification');

    $this->assertDatabaseCount('gift_card_offers', 1);
    $this->assertDatabaseHas('gift_card_offers', [
        'id' => $offer->getKey(),
        'status' => GiftCardOfferStatus::Paused->value,
    ]);

    $level = KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
    ]);
    KycVerification::query()->create([
        'reference' => Str::upper(Str::random(24)),
        'user_id' => $seller->getKey(),
        'kyc_level_id' => $level->getKey(),
        'subject_type' => 'business',
        'provider' => 'toden',
        'status' => 'approved',
        'expires_at' => now()->addYear(),
    ]);

    $this->actingAs($seller)
        ->get(route('giftcards.merchant-offers'))
        ->assertOk()
        ->assertSee('Create a sell offer')
        ->assertDontSee('Identity verification required');

    $createdOffer = $service->create($seller, $offerData);

    expect($createdOffer->status)->toBe(GiftCardOfferStatus::PendingReview);
    $this->assertModelExists($createdOffer);
});

it('shows the existing account and storefront details in the gift-card seller profile', function (): void {
    [, $seller] = createGiftCardTradeFixture();
    createGiftCardBusinessWorkspace($seller);
    bindGiftCardPaymentHandler();
    $this->withoutVite();

    $this->actingAs($seller)
        ->get(route('seller.giftcards.profile'))
        ->assertOk()
        ->assertSee($seller->name)
        ->assertSee('Gift Card Business')
        ->assertSee('Your gift-card activity')
        ->assertSee(route('profile.edit'), false)
        ->assertSee(route('seller.settings'), false);

    Livewire::actingAs($seller)
        ->test(MerchantProfile::class)
        ->assertSeeText($seller->name)
        ->assertSeeText('Gift Card Business')
        ->assertSeeText('Active offers')
        ->assertSeeText('Paid seller plan');
});

it('reserves the exact card amount once and returns the original order for an idempotent retry', function (): void {
    [$buyer, , , $offer] = createGiftCardTradeFixture();
    bindGiftCardPaymentHandler();
    Notification::fake();
    $service = app(GiftCardOrderService::class);
    $idempotencyKey = (string) Str::uuid();

    $first = $service->purchase($buyer, $offer->public_id, '10.00', $idempotencyKey, '127.0.0.1');
    $retry = $service->purchase($buyer, $offer->public_id, '10.00', $idempotencyKey, '127.0.0.1');
    $offer->refresh();

    expect($retry->getKey())->toBe($first->getKey());
    expect($offer->available_amount)->toBe('90.000000000000000000');
    expect($offer->reserved_amount)->toBe('10.000000000000000000');
    expect($first->orderItem->order->status)->toBe(OrderStatus::Paid);
    expect($first->orderItem->order->total)->toBe('16.50000000');

    expect(fn () => $service->purchase($buyer, $offer->public_id, '11.00', $idempotencyKey, '127.0.0.1'))
        ->toThrow(GiftCardTradeException::class, 'already used');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('gift_card_orders', 1);
});

it('stores delivery encrypted and only reveals it to the buying user', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    bindGiftCardPaymentHandler();
    Notification::fake();
    $service = app(GiftCardOrderService::class);
    $giftCardOrder = $service->purchase($buyer, $offer->public_id, '10.00', (string) Str::uuid(), '127.0.0.1');
    $order = $giftCardOrder->orderItem->order;

    $service->deliver($seller, $order->uuid, ['code' => 'GC-PRIVATE-9381', 'pin' => '4412']);
    $delivery = OrderDelivery::query()->where('order_id', $order->getKey())->firstOrFail();
    $storedCiphertext = (string) DB::table('order_deliveries')
        ->where('id', $delivery->getKey())
        ->value('content_ciphertext');

    expect($storedCiphertext)->not->toContain('GC-PRIVATE-9381');
    expect($delivery->content_ciphertext)->toContain('GC-PRIVATE-9381');
    expect($delivery->toArray())->not->toHaveKey('content_ciphertext');

    $this->actingAs($seller)
        ->get(route('giftcards.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertDontSee('GC-PRIVATE-9381');

    $this->actingAs($seller)
        ->post(route('giftcards.order.reveal', ['uuid' => $order->uuid]))
        ->assertNotFound();

    $response = $this->actingAs($buyer)
        ->post(route('giftcards.order.reveal', ['uuid' => $order->uuid]));

    $response->assertOk()
        ->assertSee('GC-PRIVATE-9381')
        ->assertSee('4412')
        ->assertHeaderContains('Cache-Control', 'no-store');

    expect(GiftCardOrder::query()->findOrFail($giftCardOrder->getKey())->delivered_at)->not->toBeNull();
    Notification::assertSentTo($buyer, GiftCardOrderNotification::class);
});

it('releases escrow to the seller after the gift-card confirmation window expires', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    $buyerAccount = fundGiftCardWallet($buyer, '100.00');
    Notification::fake();
    $orders = app(GiftCardOrderService::class);
    $giftCardOrder = $orders->purchase($buyer, $offer->public_id, '10.00', (string) Str::uuid(), '127.0.0.1');
    $order = $giftCardOrder->orderItem->order;

    $orders->deliver($seller, $order->uuid, ['code' => 'GC-AUTO-RELEASE']);
    $giftCardOrder->refresh();
    expect($giftCardOrder->delivered_at)->not->toBeNull();
    expect($giftCardOrder->auto_release_at)->not->toBeNull();
    expect($giftCardOrder->completed_at)->toBeNull();
    $this->travelTo($giftCardOrder->auto_release_at->copy()->addMinute());

    expect(now()->greaterThanOrEqualTo($giftCardOrder->auto_release_at))->toBeTrue();
    expect($orders->releaseDueOrders())->toBe(1);
    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
    expect($giftCardOrder->fresh()->completed_at)->not->toBeNull();
    expect($offer->fresh()->available_amount)->toBe('90.000000000000000000');
    expect($offer->fresh()->reserved_amount)->toBe('0.000000000000000000');
    expect($offer->fresh()->sold_amount)->toBe('10.000000000000000000');
    expect($buyerAccount->fresh()->ledger_balance)->toBe('83.50000000');
    expect(WalletAccount::query()
        ->where('owner_type', $seller->getMorphClass())
        ->where('owner_id', $seller->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'USD')
        ->value('ledger_balance'))->toBe('13.50000000');
    expect($order->hold->fresh()->status)->toBe(HoldStatus::Released);

    $this->travelBack();
});

it('refunds the buyer and restores reserved card value when the seller cancels before delivery', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    $buyerAccount = fundGiftCardWallet($buyer, '100.00');
    Notification::fake();
    $orders = app(GiftCardOrderService::class);
    $giftCardOrder = $orders->purchase($buyer, $offer->public_id, '10.00', (string) Str::uuid(), '127.0.0.1');
    $order = $giftCardOrder->orderItem->order;

    $orders->cancel($seller, $order->uuid, 'Cannot fulfil the card');

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded);
    expect($giftCardOrder->fresh()->cancelled_at)->not->toBeNull();
    expect($offer->fresh()->available_amount)->toBe('100.000000000000000000');
    expect($offer->fresh()->reserved_amount)->toBe('0.000000000000000000');
    expect($buyerAccount->fresh()->ledger_balance)->toBe('100.00000000');
    expect($order->hold->fresh()->status)->toBe(HoldStatus::Refunded);
    Notification::assertSentTo($buyer, GiftCardOrderNotification::class);
    Notification::assertSentTo($seller, GiftCardOrderNotification::class, fn (GiftCardOrderNotification $notification): bool => $notification->orderUuid === $order->uuid
        && str_contains($notification->body, 'You cancelled order'));
});

it('notifies the seller and the buyer when the buyer cancels a gift-card order', function (): void {
    [$buyer, $seller, , $offer] = createGiftCardTradeFixture();
    fundGiftCardWallet($buyer, '100.00');
    Notification::fake();
    $orders = app(GiftCardOrderService::class);
    $giftCardOrder = $orders->purchase($buyer, $offer->public_id, '10.00', (string) Str::uuid(), '127.0.0.1');
    $order = $giftCardOrder->orderItem->order;

    $orders->cancel($buyer, $order->uuid, 'Changed my mind');

    Notification::assertSentTo($seller, GiftCardOrderNotification::class, fn (GiftCardOrderNotification $notification): bool => $notification->orderUuid === $order->uuid
        && $notification->title === 'Buyer cancelled gift-card order'
        && str_contains($notification->body, $order->order_number));
    Notification::assertSentTo($buyer, GiftCardOrderNotification::class, fn (GiftCardOrderNotification $notification): bool => $notification->orderUuid === $order->uuid
        && str_contains($notification->body, 'You cancelled order'));
    Notification::assertNotSentTo($buyer, MarketplaceOrderRefunded::class);
    Notification::assertNotSentTo($seller, MarketplaceOrderCanceledByBuyer::class);
});
