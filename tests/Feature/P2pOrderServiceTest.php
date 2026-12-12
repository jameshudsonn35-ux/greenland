<?php

use App\Enums\HoldStatus;
use App\Enums\OrderMessageSenderType;
use App\Enums\OrderStatus;
use App\Enums\P2pAdSide;
use App\Enums\P2pAdStatus;
use App\Enums\P2pMerchantStatus;
use App\Enums\P2pOrderStatus;
use App\Enums\P2pPriceType;
use App\Enums\SellerPlanSubscriptionStatus;
use App\Enums\WalletAccountType;
use App\Enums\WalletTransactionStatus;
use App\Exceptions\P2pTradeException;
use App\Livewire\P2p\MerchantAds;
use App\Livewire\P2p\MerchantProfile;
use App\Livewire\P2p\OfferBoard;
use App\Livewire\P2p\OrderShow;
use App\Models\Admin;
use App\Models\CurrencySetting;
use App\Models\DisputeDecision;
use App\Models\Order;
use App\Models\OrderHold;
use App\Models\OrderMessage;
use App\Models\OrderMessageRead;
use App\Models\P2pAd;
use App\Models\P2pAsset;
use App\Models\P2pAssetNetwork;
use App\Models\P2pMerchant;
use App\Models\P2pNetwork;
use App\Models\P2pOrder;
use App\Models\SellerEntitlement;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Notifications\P2pOrderNotification;
use App\Services\P2p\P2pAdService;
use App\Services\P2p\P2pDisputeResolutionService;
use App\Services\P2p\P2pMerchantManagementService;
use App\Services\P2p\P2pOrderChat;
use App\Services\P2p\P2pOrderService;
use App\Support\P2p\P2pAmount;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\P2pCryptoSeeder;
use Database\Seeders\SellerPlanSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');

    $this->seed([
        CurrencySeeder::class,
        SettingSeeder::class,
        P2pCryptoSeeder::class,
    ]);

    enableP2pTrading();
});

it('renders the buyer empty state and order summary when no P2P orders exist', function (): void {
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $this->withoutVite();

    $this->actingAs($buyer)
        ->get(route('p2p.orders'))
        ->assertOk()
        ->assertSee('Buying orders')
        ->assertSee('All orders')
        ->assertSee('Waiting for crypto')
        ->assertSee('No orders found')
        ->assertSee('role="status"', false)
        ->assertSee('Browse offers');
});

it('reserves an offer and holds the buyers wallet funds when placing an order', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $ad->forceFill(['fulfil_minutes' => 15])->save();
    $now = now()->startOfSecond();
    $this->travelTo($now);
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    Notification::fake();

    $order = app(P2pOrderService::class)->create(
        $buyer,
        $ad->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    );

    $hold = OrderHold::query()->where('order_id', $order->order_id)->firstOrFail();
    $marketplaceOrder = Order::query()->findOrFail($order->order_id);

    expect($order->status)->toBe(P2pOrderStatus::AwaitingCrypto);
    expect($order->fiat_amount)->toBe('5000.00000000');
    expect($order->quantity)->toBe('3.333333000000000000');
    expect($hold->status)->toBe(HoldStatus::Held);
    expect($marketplaceOrder->status)->toBe(OrderStatus::Paid);
    expect($marketplaceOrder->protection_mode)->toBe('internal_restricted');
    expect($buyerAccount->fresh()->ledger_balance)->toBe('95000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('3.333333000000000000');
    expect($order->expires_at->equalTo($now->copy()->addMinutes(15)))->toBeTrue();

    $this->assertDatabaseHas('p2p_orders', [
        'id' => $order->getKey(),
        'buyer_id' => $buyer->getKey(),
        'merchant_id' => $seller->getKey(),
        'receive_address' => 'T'.str_repeat('1', 33),
    ]);
    Notification::assertSentTo($seller, P2pOrderNotification::class, function (P2pOrderNotification $notification) use ($seller): bool {
        return $notification->toArray($seller)['route'] === 'merchant.p2p.order';
    });

    $this->travelBack();
});

it('does not charge or reserve inventory twice when the buyer retries an order', function (): void {
    [$buyer, , $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $key = (string) Str::uuid();
    $service = app(P2pOrderService::class);

    $first = $service->create($buyer, $ad->reference, 'fiat', '5000.00', 'T'.str_repeat('1', 33), $key);
    $retry = $service->create($buyer, $ad->reference, 'fiat', '5000.00', 'T'.str_repeat('1', 33), $key);

    expect($retry->getKey())->toBe($first->getKey());
    expect($buyerAccount->fresh()->ledger_balance)->toBe('95000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('3.333333000000000000');
    $this->assertDatabaseCount('p2p_orders', 1);
});

it('refunds the buyer and restores reserved inventory when an order is cancelled before crypto is sent', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $service = app(P2pOrderService::class);
    $order = $service->create($buyer, $ad->reference, 'fiat', '5000.00', 'T'.str_repeat('1', 33), (string) Str::uuid());

    $cancelled = $service->cancel($buyer, (int) $order->getKey());

    expect($cancelled->status)->toBe(P2pOrderStatus::Cancelled);
    expect($buyerAccount->fresh()->ledger_balance)->toBe('100000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
    expect(OrderHold::query()->where('order_id', $order->order_id)->firstOrFail()->status)->toBe(HoldStatus::Refunded);

    Notification::assertSentTo($seller, P2pOrderNotification::class, fn (P2pOrderNotification $notification): bool => $notification->title === 'P2P order cancelled'
        && str_contains($notification->body, 'The buyer cancelled'));
    Notification::assertSentTo($buyer, P2pOrderNotification::class, fn (P2pOrderNotification $notification): bool => $notification->title === 'P2P order cancelled'
        && str_contains($notification->body, 'You cancelled order'));
});

it('releases the held fiat to the seller only after the buyer confirms crypto receipt', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $service = app(P2pOrderService::class);
    $order = $service->create($buyer, $ad->reference, 'fiat', '5000.00', 'T'.str_repeat('1', 33), (string) Str::uuid());

    $service->markCryptoSent($seller, (int) $order->getKey(), str_repeat('a', 64));
    $completed = $service->confirmReceived($buyer, (int) $order->getKey());

    expect($completed->status)->toBe(P2pOrderStatus::Completed);
    expect(Order::query()->findOrFail($order->order_id)->status)->toBe(OrderStatus::Completed);
    expect(OrderHold::query()->where('order_id', $order->order_id)->firstOrFail()->status)->toBe(HoldStatus::Released);
    expect(WalletAccount::query()
        ->where('owner_type', $seller->getMorphClass())
        ->where('owner_id', $seller->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'NGN')
        ->value('ledger_balance'))->toBe('5000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
    expect($ad->fresh()->sold_qty)->toBe('3.333333000000000000');

    Notification::assertSentTo($buyer, P2pOrderNotification::class, fn (P2pOrderNotification $notification): bool => $notification->title === 'Crypto transfer marked as sent');
    Notification::assertSentTo($seller, P2pOrderNotification::class, fn (P2pOrderNotification $notification): bool => $notification->title === 'P2P order completed');
});

it('rejects a buyer attempting to trade on their own offer without changing funds or inventory', function (): void {
    [, $seller, $ad] = createP2pTradeFixture();
    $account = fundP2pWallet($seller, '100000.00');
    Notification::fake();

    expect(fn () => app(P2pOrderService::class)->create(
        $seller,
        $ad->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    ))->toThrow(P2pTradeException::class);

    expect($account->fresh()->ledger_balance)->toBe('100000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
    $this->assertDatabaseCount('p2p_orders', 0);
});

it('keeps the trade lifecycle closed when the production P2P gates are disabled', function (): void {
    [$buyer, , $ad] = createP2pTradeFixture();
    fundP2pWallet($buyer, '100000.00');
    Setting::query()->where('key', 'services.p2p.crypto_enabled')->update(['value' => '0']);
    Setting::flush();
    Notification::fake();

    expect(fn () => app(P2pOrderService::class)->create(
        $buyer,
        $ad->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    ))->toThrow(P2pTradeException::class);

    $this->assertDatabaseCount('p2p_orders', 0);
    $this->assertDatabaseCount('orders', 0);
});

it('shows only a participant their P2P orders and order details', function (): void {
    [$buyer, , $ad] = createP2pTradeFixture();
    fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $order = app(P2pOrderService::class)->create(
        $buyer,
        $ad->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    );
    $this->withoutVite();
    Setting::query()->where('key', 'p2p.enabled')->update(['value' => '0']);
    Setting::flush();

    $this->actingAs($buyer)
        ->get(route('p2p.orders'))
        ->assertOk()
        ->assertSee($order->reference);
    $this->get(route('p2p.order', ['reference' => $order->reference]))
        ->assertOk()
        ->assertSee($order->reference)
        ->assertSee('T'.str_repeat('1', 33));
    $seller = User::query()->findOrFail($order->merchant_id);
    $this->seed(SellerPlanSeeder::class);
    createP2pSellerSubscription($seller);
    $seller->sellerProfile()->create([
        'store_name' => 'P2P Business Store',
        'slug' => 'p2p-business-store-'.$seller->getKey(),
    ]);

    $this->actingAs($seller)
        ->get(route('merchant.p2p.orders'))
        ->assertOk()
        ->assertSee($order->reference);

    $stranger = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($stranger)
        ->get(route('p2p.order', ['reference' => $order->reference]))
        ->assertNotFound();
});

it('allows an approved merchant to publish and pause a sell offer', function (): void {
    [$buyer, $seller, $existingAd] = createP2pTradeFixture();
    $this->seed(SellerPlanSeeder::class);
    createP2pSellerSubscription($seller);
    $seller->sellerProfile()->create([
        'store_name' => 'P2P Business Store',
        'slug' => 'p2p-business-store-'.$seller->getKey(),
    ]);
    $this->withoutVite();
    $this->actingAs($seller)
        ->get(route('merchant.p2p.ads'))
        ->assertOk()
        ->assertSee('Create sell offer')
        ->assertSee('Business P2P selling')
        ->assertSee('Sell crypto to buyers')
        ->assertSee(route('merchant.p2p.orders'), false);

    $service = app(P2pAdService::class);
    $ad = $service->create($seller, [
        'asset_id' => (int) $existingAd->p2p_asset_id,
        'asset_network_id' => (int) $existingAd->p2p_asset_network_id,
        'fiat_currency' => 'NGN',
        'price' => '1500',
        'total_qty' => '5',
        'min_fiat_amount' => '5000',
        'max_fiat_amount' => '100000',
        'fulfil_minutes' => 30,
        'terms' => 'Transfer promptly.',
        'require_verified_buyer' => false,
    ]);

    expect($ad->status)->toBe(P2pAdStatus::Active);
    expect($ad->side)->toBe(P2pAdSide::Sell);

    $paused = $service->setStatus($seller, (int) $ad->getKey(), 'paused');

    expect($paused->status)->toBe(P2pAdStatus::Paused);

    Livewire::actingAs($seller)
        ->test(MerchantAds::class)
        ->set('price', '1500')
        ->set('totalQuantity', '4')
        ->set('minimumFiat', '5000')
        ->set('maximumFiat', '100000')
        ->set('terms', '')
        ->call('createAd')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success', message: 'Your sell offer is live.');

    fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $order = app(P2pOrderService::class)->create(
        $buyer,
        $existingAd->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    );
    [$otherBuyer, , $otherAd] = createP2pTradeFixture();
    fundP2pWallet($otherBuyer, '100000.00');
    $otherOrder = app(P2pOrderService::class)->create(
        $otherBuyer,
        $otherAd->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('2', 33),
        (string) Str::uuid(),
    );

    $this->actingAs($seller)
        ->get(route('merchant.p2p.ads'))
        ->assertOk()
        ->assertSee('Incoming P2P orders')
        ->assertSee($order->reference)
        ->assertDontSee($otherOrder->reference)
        ->assertSee('Review order')
        ->assertSee('aria-current="page"', false);
    $this->get(route('merchant.p2p.orders'))
        ->assertOk()
        ->assertSee($order->reference)
        ->assertSee($buyer->name);
    $this->get(route('merchant.p2p.order', ['reference' => $order->reference]))
        ->assertOk()
        ->assertSee('Mark crypto as sent')
        ->assertSee('Order chat');
});

it('requires a P2P merchant profile before opening business ads and selling orders', function (): void {
    $seller = User::factory()->create(['email_verified_at' => now()]);
    $this->seed(SellerPlanSeeder::class);
    createP2pSellerSubscription($seller);
    $seller->sellerProfile()->create([
        'store_name' => 'P2P Business Store',
        'slug' => 'p2p-business-store-'.$seller->getKey(),
    ]);
    $this->withoutVite();

    $this->actingAs($seller)
        ->get(route('merchant.p2p.ads'))
        ->assertRedirect(route('merchant.p2p.profile'));
    $this->get(route('merchant.p2p.orders'))
        ->assertRedirect(route('merchant.p2p.profile'));
    $this->get(route('merchant.p2p.profile'))
        ->assertOk()
        ->assertSee('Set up your merchant profile first')
        ->assertSee('Create merchant profile');

    Livewire::actingAs($seller)
        ->test(MerchantProfile::class)
        ->call('saveProfile')
        ->assertHasErrors(['acceptTerms' => 'accepted'])
        ->set('displayName', 'P2P Trader')
        ->set('acceptTerms', true)
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success', message: 'P2P merchant profile saved.');

    $merchant = P2pMerchant::query()->where('user_id', $seller->getKey())->firstOrFail();

    expect($merchant->status)->toBe(P2pMerchantStatus::Pending);
    expect($merchant->display_name)->toBe('P2P Trader');
    expect($merchant->terms_accepted_at)->not->toBeNull();
    $this->assertDatabaseCount('p2p_merchants', 1);

    $this->get(route('merchant.p2p.ads'))
        ->assertOk()
        ->assertSee('Merchant approval required')
        ->assertDontSee('Create sell offer');
});

it('lets merchants edit their public name while preserving review data and escaping it in the profile', function (): void {
    $seller = User::factory()->create(['email_verified_at' => now()]);
    $this->seed(SellerPlanSeeder::class);
    createP2pSellerSubscription($seller);
    $seller->sellerProfile()->create([
        'store_name' => 'P2P Business Store',
        'slug' => 'p2p-business-store-'.$seller->getKey(),
    ]);
    $merchant = P2pMerchant::query()->create([
        'user_id' => $seller->getKey(),
        'status' => P2pMerchantStatus::Pending,
        'display_name' => 'Original P2P Name',
        'terms_accepted_at' => now(),
        'completed_count' => 3,
        'cancelled_count' => 1,
        'positive_count' => 2,
        'negative_count' => 1,
        'release_seconds_total' => 3600,
        'release_samples' => 3,
    ]);
    $updatedName = 'Trader <script>alert(1)</script>';
    $this->withoutVite();

    Livewire::actingAs($seller)
        ->test(MerchantProfile::class)
        ->set('displayName', $updatedName)
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success', message: 'P2P merchant profile saved.');

    $this->assertDatabaseHas('p2p_merchants', [
        'id' => $merchant->getKey(),
        'status' => P2pMerchantStatus::Pending->value,
        'display_name' => $updatedName,
        'completed_count' => 3,
        'cancelled_count' => 1,
        'positive_count' => 2,
        'negative_count' => 1,
        'release_seconds_total' => 3600,
        'release_samples' => 3,
    ]);

    $this->get(route('merchant.p2p.profile'))
        ->assertOk()
        ->assertSee($updatedName)
        ->assertDontSee($updatedName, false)
        ->assertSee('Completed trades');
});

it('requires a paid seller subscription with the P2P listing feature to publish offers', function (): void {
    [, $seller, $ad] = createP2pTradeFixture();
    $this->seed(SellerPlanSeeder::class);

    $expired = createP2pSellerSubscription(
        $seller,
        SellerPlanSubscriptionStatus::Expired,
        '10.00000000',
        false,
    );
    SellerEntitlement::query()->create([
        'user_id' => $seller->getKey(),
        'seller_plan_subscription_id' => $expired->getKey(),
        'feature_key' => 'p2p_listings',
        'bool_value' => true,
        'expires_at' => null,
    ]);

    $data = [
        'asset_id' => (int) $ad->p2p_asset_id,
        'asset_network_id' => (int) $ad->p2p_asset_network_id,
        'fiat_currency' => 'NGN',
        'price' => '1500',
        'total_qty' => '5',
        'min_fiat_amount' => '5000',
        'max_fiat_amount' => '100000',
        'fulfil_minutes' => 30,
        'terms' => null,
        'require_verified_buyer' => false,
    ];

    expect(fn () => app(P2pAdService::class)->create($seller, $data))
        ->toThrow(P2pTradeException::class, 'active paid seller plan');

    Livewire::actingAs($seller)
        ->test(MerchantAds::class)
        ->assertSee('A paid seller plan is required')
        ->assertDontSee('Publish sell offer');
});

it('does not allow trial, zero-price, or expired subscriptions to publish P2P offers', function (
    SellerPlanSubscriptionStatus $status,
    string $amount,
    bool $periodEnded,
): void {
    [, $seller, $ad] = createP2pTradeFixture();
    $this->seed(SellerPlanSeeder::class);
    createP2pSellerSubscription($seller, $status, $amount, true, $periodEnded);

    expect(fn () => app(P2pAdService::class)->create($seller, [
        'asset_id' => (int) $ad->p2p_asset_id,
        'asset_network_id' => (int) $ad->p2p_asset_network_id,
        'fiat_currency' => 'NGN',
        'price' => '1500',
        'total_qty' => '5',
        'min_fiat_amount' => '5000',
        'max_fiat_amount' => '100000',
        'fulfil_minutes' => 30,
        'terms' => null,
        'require_verified_buyer' => false,
    ]))->toThrow(P2pTradeException::class, 'active paid seller plan');
})->with([
    'trial subscription' => [SellerPlanSubscriptionStatus::Trialing, '10.00000000', false],
    'zero-price subscription' => [SellerPlanSubscriptionStatus::Active, '0.00000000', false],
    'expired billing period' => [SellerPlanSubscriptionStatus::Active, '10.00000000', true],
]);

it('filters the offer board through searchable selection dialogs', function (): void {
    createP2pTradeFixture();

    Livewire::test(OfferBoard::class)
        ->assertSee('p2p/assets/usdt.svg')
        ->call('openPicker', 'asset')
        ->assertSee('Choose a crypto asset')
        ->set('pickerSearch', 'no-such-asset')
        ->assertSee('No matching assets')
        ->set('pickerSearch', 'USDT')
        ->call('selectPickerOption', 'USDT')
        ->assertSet('asset', 'USDT')
        ->assertSet('picker', '')
        ->call('openPicker', 'network')
        ->call('selectPickerOption', 'TRC20')
        ->assertSet('network', 'TRC20')
        ->assertSet('picker', '');
});

it('shows country flags in the P2P pay-with currency picker', function (): void {
    Livewire::test(OfferBoard::class)
        ->call('openPicker', 'fiat')
        ->assertSee('Choose a currency')
        ->assertSee('wire:key="p2p-fiat-choice-NGN"', false)
        ->assertSee('fi fi-ng', false)
        ->assertSee('Nigerian Naira')
        ->call('selectPickerOption', 'NGN')
        ->assertSet('fiat', 'NGN')
        ->assertSee('fi fi-ng', false);
});

it('keeps P2P chat participant-only and marks only public messages as read', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    fundP2pWallet($buyer, '100000.00');
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    Notification::fake();

    Livewire::actingAs($buyer)
        ->test(OrderShow::class, ['reference' => $order->reference])
        ->set('messageBody', 'I can see the order transfer.')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSee('I can see the order transfer.');

    $message = OrderMessage::query()
        ->where('order_id', $order->order_id)
        ->where('body', 'I can see the order transfer.')
        ->firstOrFail();
    $internal = OrderMessage::query()->create([
        'order_id' => $order->order_id,
        'sender_id' => null,
        'sender_type' => OrderMessageSenderType::Staff,
        'body' => 'Internal staff note',
        'is_internal' => true,
    ]);

    Livewire::actingAs($seller)
        ->test(OrderShow::class, ['reference' => $order->reference])
        ->assertSee('I can see the order transfer.')
        ->assertDontSee('Internal staff note');

    $read = OrderMessageRead::query()
        ->where('order_id', $order->order_id)
        ->where('user_id', $seller->getKey())
        ->firstOrFail();
    $marketplaceOrder = Order::query()->findOrFail($order->order_id);
    expect($message->sender_type)->toBe(OrderMessageSenderType::Buyer)
        ->and($read->last_read_message_id)->toBe($message->getKey())
        ->and($internal->getKey())->toBeGreaterThan($message->getKey())
        ->and($marketplaceOrder->unreadMessagesFor($seller))->toBe(0);

    Notification::assertSentTo($seller, P2pOrderNotification::class, function (P2pOrderNotification $notification) use ($seller): bool {
        return $notification->toArray($seller)['route'] === 'merchant.p2p.order';
    });

    $stranger = User::factory()->create(['email_verified_at' => now()]);
    expect(fn () => app(P2pOrderChat::class)->messages($stranger, $order->reference))
        ->toThrow(ModelNotFoundException::class);
});

it('keeps completed P2P order chat read-only', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $orders = app(P2pOrderService::class);
    $order = $orders->create(
        $buyer,
        $ad->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    );
    $orders->markCryptoSent($seller, (int) $order->getKey(), str_repeat('a', 64));
    $orders->confirmReceived($buyer, (int) $order->getKey());

    Livewire::actingAs($buyer)
        ->test(OrderShow::class, ['reference' => $order->reference])
        ->assertSee('Order chat')
        ->assertSee('This order is closed')
        ->assertDontSee('Send message');

    expect(fn () => app(P2pOrderChat::class)->send($buyer, $order->reference, 'I have a question.'))
        ->toThrow(P2pTradeException::class, 'no longer available');
});

it('does not allow a non-merchant to publish or manage another merchant offer', function (): void {
    [, $seller, $ad] = createP2pTradeFixture();
    $stranger = User::factory()->create(['email_verified_at' => now()]);
    $service = app(P2pAdService::class);
    $data = [
        'asset_id' => (int) $ad->p2p_asset_id,
        'asset_network_id' => (int) $ad->p2p_asset_network_id,
        'fiat_currency' => 'NGN',
        'price' => '1500',
        'total_qty' => '5',
        'min_fiat_amount' => '5000',
        'max_fiat_amount' => '100000',
        'fulfil_minutes' => 30,
        'terms' => null,
        'require_verified_buyer' => false,
    ];

    expect(fn () => $service->create($stranger, $data))
        ->toThrow(P2pTradeException::class);
    expect(fn () => $service->setStatus($stranger, (int) $ad->getKey(), 'closed'))
        ->toThrow(P2pTradeException::class);

    expect($seller->getKey())->not->toBe($stranger->getKey());
    expect($ad->fresh()->status)->toBe(P2pAdStatus::Active);
});

it('formats fiat display amounts without floating point rounding errors', function (): void {
    expect(P2pAmount::fiat('1.005', 2))->toBe('1.01');
    expect(P2pAmount::fiat('999999999999999999999999.99', 2))
        ->toBe('999,999,999,999,999,999,999,999.99');
});

it('splits disputed funds and inventory exactly at the original P2P price', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    $admin = createP2pAdmin(['p2p-orders.resolve']);

    $resolved = app(P2pDisputeResolutionService::class)->resolve(
        $admin,
        (int) $order->getKey(),
        'partial_refund',
        '2000.00',
        'The buyer received only two USDT on the stated network.',
        'Wallet receipt and transaction details were reviewed.',
    );

    $hold = OrderHold::query()->where('order_id', $order->order_id)->firstOrFail();
    $marketplaceOrder = Order::query()->findOrFail($order->order_id);
    $decision = DisputeDecision::query()->firstOrFail();
    $sellerAccount = WalletAccount::query()
        ->where('owner_type', $seller->getMorphClass())
        ->where('owner_id', $seller->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'NGN')
        ->firstOrFail();
    $holdAccount = WalletAccount::query()
        ->where('type', WalletAccountType::OrderHold->value)
        ->where('currency_code', 'NGN')
        ->firstOrFail();

    expect($resolved->status)->toBe(P2pOrderStatus::PartiallySettled);
    expect($resolved->quantity)->toBe('2.000000000000000000');
    expect($hold->status)->toBe(HoldStatus::PartiallySettled);
    expect($hold->refund_wallet_transaction_id)->not->toBe($hold->settlement_wallet_transaction_id);
    expect(WalletTransaction::query()->findOrFail($hold->refund_wallet_transaction_id)->user_id)->toBe($buyer->getKey());
    expect(WalletTransaction::query()->findOrFail($hold->settlement_wallet_transaction_id)->user_id)->toBe($seller->getKey());
    expect($holdAccount->ledger_balance)->toBe('0.00000000');
    expect($buyerAccount->fresh()->ledger_balance)->toBe('97000.00000000');
    expect($sellerAccount->ledger_balance)->toBe('3000.00000000');
    expect($marketplaceOrder->status)->toBe(OrderStatus::PartiallyRefunded);
    expect($marketplaceOrder->payment_state)->toBe('partially_refunded');
    expect($marketplaceOrder->fulfillment_state)->toBe('partially_completed');
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
    expect($ad->fresh()->sold_qty)->toBe('2.000000000000000000');
    expect($decision->decision)->toBe('partial_refund');
    expect($decision->refund_amount)->toBe('2000.00000000');
    expect($decision->release_amount)->toBe('3000.00000000');
    expect($decision->released_asset_amount)->toBe('2.000000000000000000');
    expect($decision->second_approver_id)->toBeNull();
    expect(WalletTransaction::query()
        ->whereIn('type', ['refund', 'sale'])
        ->where('idempotency_key', 'like', 'p2p-dispute-%')
        ->count())->toBe(2);
    $this->assertDatabaseHas('refunds', [
        'order_id' => $order->order_id,
        'amount' => '2000.00000000',
        'initiated_by_id' => $admin->getKey(),
        'status' => 'completed',
    ]);
    $this->assertDatabaseHas('order_state_transitions', [
        'order_id' => $order->order_id,
        'from_state' => 'disputed',
        'to_state' => 'partially_refunded',
        'actor_type' => 'admin',
        'actor_id' => $admin->getKey(),
    ]);

    Notification::assertSentTo($buyer, P2pOrderNotification::class);
    Notification::assertSentTo($seller, P2pOrderNotification::class);
});

it('refunds the full hold and releases all reserved inventory when staff decide for the buyer', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    $admin = createP2pAdmin(['p2p-orders.resolve']);

    app(P2pDisputeResolutionService::class)->resolve(
        $admin,
        (int) $order->getKey(),
        'full_refund',
        '0',
        'The seller did not deliver the agreed crypto amount.',
    );

    expect(P2pOrder::query()->findOrFail($order->getKey())->status)->toBe(P2pOrderStatus::Refunded);
    expect(Order::query()->findOrFail($order->order_id)->status)->toBe(OrderStatus::Refunded);
    expect(OrderHold::query()->where('order_id', $order->order_id)->value('status'))->toBe(HoldStatus::Refunded);
    expect($buyerAccount->fresh()->ledger_balance)->toBe('100000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
    expect($ad->fresh()->sold_qty)->toBe('0.000000000000000000');
    $this->assertDatabaseHas('refunds', [
        'order_id' => $order->order_id,
        'amount' => '5000.00000000',
        'reason' => 'p2p_dispute_full_refund',
        'status' => 'completed',
    ]);
});

it('releases the full hold and sells all reserved inventory when staff decide for the seller', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    $admin = createP2pAdmin(['p2p-orders.resolve']);

    app(P2pDisputeResolutionService::class)->resolve(
        $admin,
        (int) $order->getKey(),
        'release',
        '0',
        'The seller provided sufficient evidence of the full transfer.',
    );

    $sellerBalance = WalletAccount::query()
        ->where('owner_type', $seller->getMorphClass())
        ->where('owner_id', $seller->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'NGN')
        ->value('ledger_balance');

    expect(P2pOrder::query()->findOrFail($order->getKey())->status)->toBe(P2pOrderStatus::Completed);
    expect(Order::query()->findOrFail($order->order_id)->status)->toBe(OrderStatus::Completed);
    expect(OrderHold::query()->where('order_id', $order->order_id)->value('status'))->toBe(HoldStatus::Released);
    expect($buyerAccount->fresh()->ledger_balance)->toBe('95000.00000000');
    expect($sellerBalance)->toBe('5000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
    expect($ad->fresh()->sold_qty)->toBe('3.333333000000000000');
    $this->assertDatabaseMissing('refunds', ['order_id' => $order->order_id]);
});

it('rejects invalid dispute splits without changing wallet balances or inventory', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    $admin = createP2pAdmin(['p2p-orders.resolve']);

    expect(fn () => app(P2pDisputeResolutionService::class)->resolve(
        $admin,
        (int) $order->getKey(),
        'partial_refund',
        '5000.001',
        'Invalid split',
    ))->toThrow(ValidationException::class);

    expect($buyerAccount->fresh()->ledger_balance)->toBe('95000.00000000');
    expect($ad->fresh()->reserved_qty)->toBe('3.333333000000000000');
    expect(P2pOrder::query()->findOrFail($order->getKey())->status)->toBe(P2pOrderStatus::Disputed);
    $this->assertDatabaseCount('dispute_decisions', 0);
    $this->assertDatabaseCount('refunds', 0);
});

it('prevents an admin without dispute permission from settling a P2P hold', function (): void {
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    $buyerAccount = fundP2pWallet($buyer, '100000.00');
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    $admin = createP2pAdmin(['p2p-orders.view']);

    expect(fn () => app(P2pDisputeResolutionService::class)->resolve(
        $admin,
        (int) $order->getKey(),
        'full_refund',
        '0',
        'Unauthorized attempt',
    ))->toThrow(AuthorizationException::class);

    expect($buyerAccount->fresh()->ledger_balance)->toBe('95000.00000000');
    expect(OrderHold::query()->where('order_id', $order->order_id)->value('status'))->toBe(HoldStatus::Disputed);
    expect($ad->fresh()->reserved_qty)->toBe('3.333333000000000000');
    $this->assertDatabaseCount('dispute_decisions', 0);
});

it('supports staff-created pending merchants and records manual approval and suspension', function (): void {
    [, $seller, $ad] = createP2pTradeFixture();
    $admin = createP2pAdmin(['p2p-merchants.approve', 'p2p-merchants.suspend']);
    $applicant = User::factory()->create(['email_verified_at' => now()]);
    $termsAcceptedAt = now()->subDay()->startOfSecond();
    $service = app(P2pMerchantManagementService::class);

    $pending = $service->createPending($admin, (int) $applicant->getKey(), 'Manual Merchant', $termsAcceptedAt);
    $approved = $service->approve($admin, (int) $pending->getKey(), 'Identity and terms verified by staff.');
    $sellerMerchantId = (int) P2pMerchant::query()->where('user_id', $seller->getKey())->value('id');
    $suspended = $service->suspend($admin, $sellerMerchantId, 'Repeated order violations.');

    expect($pending->status)->toBe(P2pMerchantStatus::Pending);
    expect($pending->terms_accepted_at->equalTo($termsAcceptedAt))->toBeTrue();
    expect($approved->status)->toBe(P2pMerchantStatus::Approved);
    expect($approved->reviewed_by)->toBe($admin->getKey());
    expect($approved->review_note)->toBe('Identity and terms verified by staff.');
    expect($suspended->status)->toBe(P2pMerchantStatus::Suspended);
    expect($suspended->review_note)->toBe('Repeated order violations.');
    expect($ad->fresh()->status)->toBe(P2pAdStatus::Paused);
    expect($ad->fresh()->reserved_qty)->toBe('0.000000000000000000');
});

it('renders the P2P order and merchant resources for authorized staff', function (): void {
    $this->withoutVite();
    [$buyer, $seller, $ad] = createP2pTradeFixture();
    fundP2pWallet($buyer, '100000.00');
    Notification::fake();
    $order = createDisputedP2pOrder($buyer, $seller, $ad);
    $admin = createP2pAdmin([
        'p2p-orders.view',
        'p2p-orders.resolve',
        'p2p-merchants.view',
        'p2p-merchants.approve',
    ]);
    $admin->forceFill(['two_factor_confirmed_at' => now()])->save();

    $this->actingAs($admin, 'admin')
        ->get(route('filament.admin.resources.p2p-orders.index'))
        ->assertOk()
        ->assertSee($order->reference)
        ->assertSee(__('Inspect'))
        ->assertSee(__('Resolve dispute'));

    $this->get(route('filament.admin.resources.p2p-merchants.index'))
        ->assertOk()
        ->assertSee('Verified P2P Merchant')
        ->assertSee(__('Add merchant for review'));
});

function enableP2pTrading(): void
{
    Setting::query()->whereIn('key', [
        'p2p.enabled',
        'p2p.trading_enabled',
        'services.p2p.enabled',
        'services.p2p.crypto_enabled',
        'payments.checkout_enabled',
        'payments.wallet_enabled',
        'orders.protection_enabled',
    ])->update(['value' => '1']);
    Setting::query()->where('key', 'orders.protection_mechanism')->update(['value' => 'internal_restricted']);
    Setting::flush();

    CurrencySetting::query()->where('currency_code', 'NGN')->firstOrFail()->forceFill([
        'enabled_for_checkout' => true,
        'enabled_for_refunds' => true,
        'enabled_for_seller_earnings' => true,
        'in_maintenance' => false,
    ])->save();
}

function createP2pSellerSubscription(
    User $seller,
    SellerPlanSubscriptionStatus $status = SellerPlanSubscriptionStatus::Active,
    string $amount = '10.00000000',
    bool $syncEntitlements = true,
    bool $periodEnded = false,
): SellerPlanSubscription {
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->first();

    $subscription = SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => P2pAmount::decimal($amount)->isZero() ? null : $price?->getKey(),
        'status' => $status,
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => $amount,
        'commission_rate_snapshot' => $plan->commission_rate,
        'plan_version' => $plan->version,
        'current_period_start' => now()->subDay(),
        'current_period_end' => $periodEnded ? now()->subSecond() : now()->addMonth(),
        'trial_ends_at' => $status === SellerPlanSubscriptionStatus::Trialing ? now()->addDay() : null,
        'grace_ends_at' => $status === SellerPlanSubscriptionStatus::Grace ? now()->addDay() : null,
    ]);

    if ($syncEntitlements) {
        $subscription->syncEntitlements();
    }

    return $subscription;
}

/**
 * @return array{User, User, P2pAd}
 */
function createP2pTradeFixture(): array
{
    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $seller = User::factory()->create(['email_verified_at' => now()]);
    $asset = P2pAsset::query()->where('symbol', 'USDT')->firstOrFail();
    $network = P2pNetwork::query()->where('code', 'TRC20')->firstOrFail();
    $assetNetwork = P2pAssetNetwork::query()
        ->where('p2p_asset_id', $asset->getKey())
        ->where('p2p_network_id', $network->getKey())
        ->firstOrFail();

    P2pAsset::query()->whereKey($asset->getKey())->update(['is_active' => true]);
    P2pNetwork::query()->whereKey($network->getKey())->update(['is_active' => true]);
    P2pAssetNetwork::query()->whereKey($assetNetwork->getKey())->update(['is_active' => true]);
    $asset->refresh();
    $assetNetwork->refresh();

    P2pMerchant::query()->create([
        'user_id' => $seller->getKey(),
        'status' => P2pMerchantStatus::Approved,
        'display_name' => 'Verified P2P Merchant',
        'terms_accepted_at' => now(),
    ]);

    $ad = P2pAd::query()->create([
        'reference' => 'P2PTEST'.Str::upper(Str::random(6)),
        'user_id' => $seller->getKey(),
        'side' => P2pAdSide::Sell,
        'p2p_asset_id' => $asset->getKey(),
        'p2p_network_id' => $network->getKey(),
        'p2p_asset_network_id' => $assetNetwork->getKey(),
        'fiat_currency' => 'NGN',
        'price_type' => P2pPriceType::Fixed,
        'price' => '1500.00000000',
        'total_qty' => '10.000000000000000000',
        'reserved_qty' => '0.000000000000000000',
        'sold_qty' => '0.000000000000000000',
        'min_fiat_amount' => '5000.00000000',
        'max_fiat_amount' => '100000.00000000',
        'fulfil_minutes' => 30,
        'require_verified_buyer' => false,
        'status' => P2pAdStatus::Active,
        'published_at' => now(),
    ]);

    return [$buyer, $seller, $ad];
}

function createDisputedP2pOrder(User $buyer, User $seller, P2pAd $ad): P2pOrder
{
    $service = app(P2pOrderService::class);
    $order = $service->create(
        $buyer,
        $ad->reference,
        'fiat',
        '5000.00',
        'T'.str_repeat('1', 33),
        (string) Str::uuid(),
    );

    $service->markCryptoSent($seller, (int) $order->getKey(), str_repeat('a', 64));

    return $service->openDispute($buyer, (int) $order->getKey(), 'wrong_amount', 'The buyer received only part of the transfer.');
}

/**
 * @param  list<string>  $permissions
 */
function createP2pAdmin(array $permissions): Admin
{
    $admin = Admin::query()->forceCreate([
        'name' => 'P2P Operations Admin',
        'email' => 'p2p-admin-'.Str::lower(Str::random(10)).'@example.test',
        'password' => 'password',
        'status' => 'active',
    ]);

    foreach ($permissions as $permission) {
        $admin->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => $permission,
            'guard_name' => 'admin',
        ]));
    }

    return $admin;
}

function fundP2pWallet(User $user, string $amount): WalletAccount
{
    $account = WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => 'NGN',
        'status' => 'active',
        'allow_negative' => false,
        'ledger_balance' => $amount,
        'version' => 0,
    ]);
    $transaction = WalletTransaction::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'type' => 'deposit',
        'status' => WalletTransactionStatus::Posted,
        'idempotency_key' => 'p2p-test-funding:'.Str::uuid(),
        'user_id' => $user->getKey(),
        'currency_code' => 'NGN',
        'gross' => $amount,
        'fee' => '0',
        'net' => $amount,
        'description' => 'P2P test wallet funding',
        'posted_at' => now(),
    ]);

    WalletLedgerEntry::query()->forceCreate([
        'wallet_transaction_id' => $transaction->getKey(),
        'wallet_account_id' => $account->getKey(),
        'currency_code' => 'NGN',
        'debit' => '0',
        'credit' => $amount,
        'entry_type' => 'deposit',
        'posted_at' => now(),
        'created_at' => now(),
    ]);

    return $account;
}
