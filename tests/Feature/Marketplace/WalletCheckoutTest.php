<?php

use App\Enums\HoldStatus;
use App\Enums\OrderMessageSenderType;
use App\Enums\OrderStatus;
use App\Enums\SellerReportContext;
use App\Enums\SellerReportReason;
use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletPeriod;
use App\Enums\WalletTab;
use App\Enums\WalletTransactionStatus;
use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\OrderHold;
use App\Models\OrderMessage;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\SellerProfile;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Notifications\MarketplaceOrderCanceledByBuyer;
use App\Notifications\MarketplaceOrderDelivered;
use App\Notifications\MarketplaceOrderMessageReceived;
use App\Notifications\MarketplaceOrderPlaced;
use App\Notifications\MarketplaceOrderRefunded;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Marketplace\Checkout\CheckoutService;
use App\Services\Marketplace\Checkout\PriceQuoter;
use App\Services\Wallet\Contracts\WalletReader;
use Brick\Math\BigDecimal;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function configureInternalWalletCheckout(bool $enableUsd = true): void
{
    $settings = [
        'payments.checkout_enabled' => [SettingType::Boolean, true, 'payments'],
        'payments.wallet_enabled' => [SettingType::Boolean, true, 'payments'],
        'orders.protection_enabled' => [SettingType::Boolean, true, 'orders'],
        'orders.protection_mechanism' => [SettingType::Select, 'internal_restricted', 'orders'],
        'fees.buyer_service_fee_percent' => [SettingType::Decimal, '10', 'fees'],
        'fees.platform_commission_percent' => [SettingType::Decimal, '10', 'fees'],
        'fees.rounding_mode' => [SettingType::Select, 'half_up', 'fees'],
    ];

    foreach ($settings as $key => [$type, $value, $group]) {
        $setting = Setting::query()->firstOrNew(['key' => $key]);
        $setting->forceFill([
            'value' => $type->serialize($value),
            'type' => $type,
            'group' => $group,
            'label' => $key,
            'is_public' => false,
            'is_sensitive' => true,
            'is_locked' => false,
            'default_value' => $type->serialize($value),
        ])->save();
    }

    CurrencySetting::query()->where('currency_code', 'USD')->firstOrFail()->forceFill([
        'enabled_for_display' => true,
        'enabled_for_checkout' => $enableUsd,
        'enabled_for_refunds' => $enableUsd,
        'enabled_for_seller_earnings' => $enableUsd,
        'in_maintenance' => false,
    ])->save();
}

/**
 * @return array{Product, ProductVariant|null}
 */
function prepareWalletCheckoutListing(): array
{
    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $variant = ProductVariant::query()
        ->where('product_id', $product->getKey())
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->orderBy('id')
        ->first();

    $product->forceFill([
        'price' => '100.00',
        'stock_quantity' => null,
    ])->save();

    if ($variant !== null) {
        $variant->forceFill([
            'price' => '100.00',
            'stock_quantity' => null,
        ])->save();
    }

    return [$product, $variant];
}

function setWalletCheckoutStock(Product $product, ?ProductVariant $variant, int $quantity): Product|ProductVariant
{
    $stockRecord = $variant ?? $product;
    $stockRecord->forceFill(['stock_quantity' => $quantity])->save();

    return $stockRecord;
}

function createWalletCheckoutAccount(User $user, string $balance = '0.00'): WalletAccount
{
    return WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => 'USD',
        'status' => 'active',
        'allow_negative' => false,
        'ledger_balance' => $balance,
        'version' => 0,
    ]);
}

function fundWalletCheckoutAccount(User $user, string $amount): WalletAccount
{
    $account = createWalletCheckoutAccount($user, $amount);
    $transaction = WalletTransaction::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'type' => 'deposit',
        'status' => WalletTransactionStatus::Posted,
        'idempotency_key' => 'test-funding:'.Str::uuid(),
        'user_id' => $user->getKey(),
        'currency_code' => 'USD',
        'gross' => $amount,
        'fee' => '0',
        'net' => $amount,
        'description' => 'Test wallet funding',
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

function placeWalletCheckoutOrder(
    User $buyer,
    Product $product,
    ?ProductVariant $variant,
    ?string $idempotencyKey = null,
): Order {
    $quote = app(PriceQuoter::class)->quote(
        (int) $product->getKey(),
        $variant !== null ? (int) $variant->getKey() : null,
        1,
    );

    return app(CheckoutService::class)->place(
        $buyer,
        (int) $product->getKey(),
        $variant !== null ? (int) $variant->getKey() : null,
        1,
        $idempotencyKey ?? (string) Str::uuid(),
        $quote->total,
        '127.0.0.1',
    );
}

it('charges a wallet once and keeps seller proceeds in a restricted hold', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    $seller = User::query()->findOrFail($product->seller_id);
    $buyerAccount = fundWalletCheckoutAccount($buyer, '1000.00');
    Notification::fake();
    $idempotencyKey = (string) Str::uuid();
    $order = placeWalletCheckoutOrder($buyer, $product, $variant, $idempotencyKey);
    $payment = WalletTransaction::query()
        ->where('idempotency_key', 'marketplace-order-payment:'.$order->uuid)
        ->firstOrFail();
    $hold = OrderHold::query()->where('order_id', $order->getKey())->firstOrFail();
    $entries = $payment->entries()->get();
    $feesAccount = WalletAccount::query()->where('code', 'platform_fees:USD')->firstOrFail();
    $holdAccount = WalletAccount::query()->where('code', 'order_hold:USD')->firstOrFail();
    $buyerEntry = $entries->firstWhere('wallet_account_id', $buyerAccount->getKey());
    $feesEntry = $entries->firstWhere('wallet_account_id', $feesAccount->getKey());
    $holdEntry = $entries->firstWhere('wallet_account_id', $holdAccount->getKey());

    expect($order->status)->toBe(OrderStatus::Paid);
    expect(BigDecimal::of($order->total)->compareTo('110'))->toBe(0);
    expect(BigDecimal::of($order->seller_net)->compareTo('90'))->toBe(0);
    expect($hold->status)->toBe(HoldStatus::Held);
    expect($hold->mechanism)->toBe('internal_restricted');
    expect($entries)->toHaveCount(3);
    expect(BigDecimal::of($buyerEntry->debit)->compareTo('110'))->toBe(0);
    expect(BigDecimal::of($feesEntry->credit)->compareTo('20'))->toBe(0);
    expect(BigDecimal::of($holdEntry->credit)->compareTo('90'))->toBe(0);
    expect(BigDecimal::of($buyerAccount->fresh()->ledger_balance)->compareTo('890'))->toBe(0);
    expect(BigDecimal::of($holdAccount->ledger_balance)->compareTo('90'))->toBe(0);
    Notification::assertSentTo(
        $seller,
        MarketplaceOrderPlaced::class,
        fn (MarketplaceOrderPlaced $notification): bool => $notification->toArray($seller)['parameters']['uuid'] === $order->uuid,
    );

    $this->actingAs($buyer)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Payment received.')
        ->assertSeeText('Cancel order and get a full refund')
        ->assertSeeText('Cancel this order?')
        ->assertDontSeeText('Leave a review')
        ->assertSeeText('Confirm cancellation');

    $retry = placeWalletCheckoutOrder($buyer, $product, $variant, $idempotencyKey);
    $overview = app(WalletReader::class)->overview($buyer, 'USD');
    $history = app(WalletReader::class)->history($buyer, 'USD', WalletTab::All, WalletPeriod::All, 1, 10);

    expect($retry->getKey())->toBe($order->getKey());
    expect($overview->available->minor)->toBe(89000);
    expect($history->total())->toBe(2);
    expect($history->items())->toHaveCount(2);
    $this->assertDatabaseCount('wallet_transactions', 2);
});

it('lets the buyer and seller exchange order details and notifies the other participant', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    $seller = User::query()->findOrFail($product->seller_id);
    fundWalletCheckoutAccount($buyer, '1000.00');
    Notification::fake();
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);
    $otherUser = User::factory()->create();

    $this->actingAs($otherUser)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertNotFound();

    $this->actingAs($otherUser)
        ->post(route('marketplace.order.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'This message must not be stored.',
        ])
        ->assertNotFound();

    $this->actingAs($buyer)
        ->post(route('marketplace.order.messages.store', ['uuid' => $order->uuid]), ['body' => ''])
        ->assertSessionHasErrors('body');

    $this->actingAs($buyer)
        ->post(route('marketplace.order.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'Buyer: please confirm the delivery details.',
        ])
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    Notification::assertSentTo(
        $seller,
        MarketplaceOrderMessageReceived::class,
        fn (MarketplaceOrderMessageReceived $notification): bool => $notification->toArray($seller)['parameters']['uuid'] === $order->uuid,
    );

    $this->actingAs($seller)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Buyer: please confirm the delivery details.');

    $this->actingAs($seller)
        ->post(route('marketplace.order.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'Seller: I will send the delivery details here.',
        ])
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]));

    Notification::assertSentTo($buyer, MarketplaceOrderMessageReceived::class);

    $this->actingAs($buyer)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Seller: I will send the delivery details here.');

    $messages = OrderMessage::query()->where('order_id', $order->getKey())->orderBy('id')->get();

    expect($messages)->toHaveCount(2);
    expect($messages[0]->sender_type)->toBe(OrderMessageSenderType::Buyer);
    expect($messages[1]->sender_type)->toBe(OrderMessageSenderType::Seller);
    expect($messages->every(fn (OrderMessage $message): bool => ! $message->is_internal))->toBeTrue();
});

it('prevents a seller from purchasing their own listing in the UI and checkout service', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $seller = User::query()->findOrFail($product->seller_id);
    $seller->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($seller)
        ->get(route('marketplace.show', ['slug' => $product->slug]))
        ->assertOk()
        ->assertSeeText('This is your listing.')
        ->assertDontSeeText('Buy now');

    $quote = app(PriceQuoter::class)->quote(
        (int) $product->getKey(),
        $variant !== null ? (int) $variant->getKey() : null,
        1,
    );

    expect(fn () => app(CheckoutService::class)->place(
        $seller,
        (int) $product->getKey(),
        $variant !== null ? (int) $variant->getKey() : null,
        1,
        (string) Str::uuid(),
        $quote->total,
        '127.0.0.1',
    ))->toThrow(CheckoutException::class, 'You cannot order your own listing.');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('wallet_transactions', 0);
});

it('keeps checkout closed when no currency is enabled for wallet payment', function (): void {
    $this->seed([CurrencySeeder::class]);
    configureInternalWalletCheckout(enableUsd: false);

    expect(app(CheckoutService::class)->isOpen())->toBeFalse();
});

it('rejects an underfunded order without keeping its stock reservation', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $stockRecord = setWalletCheckoutStock($product, $variant, 5);
    $buyer = User::factory()->create();
    createWalletCheckoutAccount($buyer);

    expect(fn () => placeWalletCheckoutOrder($buyer, $product, $variant))
        ->toThrow(CheckoutException::class, 'Your available wallet balance is not enough');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('wallet_transactions', 0);
    expect($stockRecord->refresh()->stock_quantity)->toBe(5);
});

it('fails closed when the cached wallet balance does not match ledger entries', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $stockRecord = setWalletCheckoutStock($product, $variant, 5);
    $buyer = User::factory()->create();
    createWalletCheckoutAccount($buyer, '1000.00');

    expect(fn () => placeWalletCheckoutOrder($buyer, $product, $variant))
        ->toThrow(RuntimeException::class, 'does not reconcile to its ledger entries');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('wallet_transactions', 0);
    expect($stockRecord->refresh()->stock_quantity)->toBe(5);
});

it('refunds the buyer before fulfillment and restores reserved stock only for the order owner', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $stockRecord = setWalletCheckoutStock($product, $variant, 5);
    $buyer = User::factory()->create();
    $seller = User::query()->findOrFail($product->seller_id);
    $buyerAccount = fundWalletCheckoutAccount($buyer, '1000.00');
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);
    Notification::fake();

    expect($stockRecord->refresh()->stock_quantity)->toBe(4);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.complete', ['uuid' => $order->uuid]))
        ->assertSessionHasErrors('order');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);

    $this->actingAs(User::factory()->create())
        ->post(route('marketplace.order.refund', ['uuid' => $order->uuid]))
        ->assertNotFound();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.refund', ['uuid' => $order->uuid]))
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    Notification::assertSentTo(
        $buyer,
        MarketplaceOrderRefunded::class,
        fn (MarketplaceOrderRefunded $notification): bool => str_contains(
            $notification->toArray($buyer)['body'],
            'wallet balance',
        ),
    );
    Notification::assertSentTo(
        $seller,
        MarketplaceOrderCanceledByBuyer::class,
        fn (MarketplaceOrderCanceledByBuyer $notification): bool => str_contains(
            $notification->toArray($seller)['body'],
            'before fulfillment',
        ),
    );

    $refund = Refund::query()->where('order_id', $order->getKey())->firstOrFail();
    $payment = WalletTransaction::query()
        ->where('idempotency_key', 'marketplace-order-payment:'.$order->uuid)
        ->firstOrFail();
    $hold = OrderHold::query()->where('order_id', $order->getKey())->firstOrFail();

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded);
    expect($refund->status)->toBe('completed');
    expect($refund->amount)->toBe('110.00000000');
    expect($hold->status)->toBe(HoldStatus::Refunded);
    expect($hold->refund_wallet_transaction_id)->toBe($refund->wallet_transaction_id);
    expect($refund->walletTransaction->reverses_transaction_id)->toBe($payment->getKey());
    expect(BigDecimal::of($buyerAccount->fresh()->ledger_balance)->compareTo('1000'))->toBe(0);
    expect($stockRecord->refresh()->stock_quantity)->toBe(5);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.refund', ['uuid' => $order->uuid]))
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]));

    Notification::assertSentToTimes($buyer, MarketplaceOrderRefunded::class, 1);
    Notification::assertSentToTimes($seller, MarketplaceOrderCanceledByBuyer::class, 1);
    $this->assertDatabaseCount('refunds', 1);
    $this->assertDatabaseCount('wallet_transactions', 3);
});

it('allows the buyer to review a completed order once and updates marketplace ratings', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    fundWalletCheckoutAccount($buyer, '1000.00');
    $seller = User::query()->findOrFail($product->seller_id);
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);
    $order->forceFill([
        'status' => OrderStatus::Completed,
        'completed_at' => now(),
    ])->save();
    $order->transitions()->create([
        'from_state' => OrderStatus::Paid->value,
        'to_state' => OrderStatus::Completed->value,
        'actor_type' => 'buyer',
        'actor_id' => $buyer->getKey(),
        'created_at' => now()->addSecond(),
    ]);
    $seller->forceFill(['avatar' => 'avatars/seller.png'])->save();
    $sellerProfile = SellerProfile::query()->firstOrNew(['user_id' => $seller->getKey()]);
    $sellerProfile->forceFill([
        'store_name' => 'Demo Seller Store',
        'slug' => 'demo-seller-'.$seller->getKey(),
        'status' => 'active',
        'image' => 'store/logo.png',
        'media_type' => 'image',
        'is_verified' => true,
        'avg_rating' => '4.80',
        'reviews_count' => 8,
        'completed_orders_count' => 24,
    ])->save();

    $this->actingAs($seller)
        ->post(route('marketplace.order.reviews.store', ['uuid' => $order->uuid]), [
            'rating' => 5,
            'comment' => 'This seller was helpful.',
        ])
        ->assertNotFound();

    $orderPage = $this->actingAs($buyer)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]));
    $orderPage->assertOk()
        ->assertSeeText('Leave a review')
        ->assertSeeText('Rate your seller')
        ->assertSee('seller-review-modal', false)
        ->assertSeeText('Verified seller')
        ->assertSeeText('Conversation closed')
        ->assertDontSee('name="body"', false)
        ->assertDontSeeText('Marketplace seller')
        ->assertSeeText('View seller store')
        ->assertSee(route('store.show', ['slug' => $sellerProfile->slug]))
        ->assertSee(Storage::disk('public')->url('store/logo.png'), false);

    expect(substr_count($orderPage->getContent(), 'size-5 shrink-0 place-items-center rounded-full bg-primary text-white'))
        ->toBe(2);

    $sellerProfile->forceFill(['image' => null, 'media_type' => 'none'])->save();
    $this->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSee(Storage::disk('public')->url('avatars/seller.png'), false);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'This completed order is sealed.',
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('order_messages', 0);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reviews.store', ['uuid' => $order->uuid]), [
            'rating' => 6,
            'comment' => 'This rating is invalid.',
        ])
        ->assertSessionHasErrors('rating');

    $this->assertDatabaseCount('order_reviews', 0);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reviews.store', ['uuid' => $order->uuid]), [
            'rating' => 5,
            'comment' => 'This seller was helpful.',
        ])
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('order_reviews', [
        'order_id' => $order->getKey(),
        'product_id' => $product->getKey(),
        'seller_id' => $seller->getKey(),
        'reviewer_id' => $buyer->getKey(),
        'rating' => 5,
        'comment' => 'This seller was helpful.',
    ]);
    expect($product->fresh()->reviews_count)->toBe(1);
    expect($product->fresh()->rating_avg)->toBe('5.00');
    expect($sellerProfile->fresh()->reviews_count)->toBe(1);
    expect($sellerProfile->fresh()->avg_rating)->toBe('5.00');

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reviews.store', ['uuid' => $order->uuid]), [
            'rating' => 4,
            'comment' => 'A second review is not allowed.',
        ])
        ->assertSessionHasErrors('review');

    $this->assertDatabaseCount('order_reviews', 1);
    $this->get(route('marketplace.show', ['slug' => $product->slug]))
        ->assertOk()
        ->assertSeeText('Completed order')
        ->assertSeeText('This seller was helpful.');
});

it('allows the buyer to review a canceled and refunded order', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    fundWalletCheckoutAccount($buyer, '1000.00');
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);
    Notification::fake();

    $this->actingAs($buyer)
        ->post(route('marketplace.order.refund', ['uuid' => $order->uuid]))
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]));

    $this->actingAs($buyer)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Leave a review')
        ->assertSeeText('Rate your seller')
        ->assertSeeText('Conversation closed')
        ->assertDontSee('name="body"', false);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'This canceled order is sealed.',
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('order_messages', 0);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reviews.store', ['uuid' => $order->uuid]), [
            'rating' => 4,
            'comment' => 'The order was canceled before delivery.',
        ])
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('order_reviews', [
        'order_id' => $order->getKey(),
        'reviewer_id' => $buyer->getKey(),
        'rating' => 4,
        'comment' => 'The order was canceled before delivery.',
    ]);
    $this->get(route('marketplace.show', ['slug' => $product->slug]))
        ->assertOk()
        ->assertSeeText('Canceled order')
        ->assertSeeText('The order was canceled before delivery.');
});

it('releases held seller proceeds once after the buyer confirms delivery', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    $seller = User::query()->findOrFail($product->seller_id);
    $seller->sellerPlanSubscriptions()->latest('id')->firstOrFail()->forceFill([
        'status' => 'active',
    ])->save();
    fundWalletCheckoutAccount($buyer, '1000.00');
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);

    $this->actingAs($seller)
        ->get(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Ready to mark this service as delivered?')
        ->assertSeeText('Your proceeds stay held until they review it and confirm.')
        ->assertSee(route('seller.orders.deliver', ['uuid' => $order->uuid]), false)
        ->assertDontSeeText('Confirm delivery and release payment');

    $this->actingAs($seller)
        ->from(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->post(route('seller.orders.deliver', ['uuid' => $order->uuid]), [
            'delivery_note' => '',
        ])
        ->assertSessionHasErrors([
            'delivery_note' => 'The delivery note field is required.',
        ]);

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->hold->fresh()->status)->toBe(HoldStatus::Held);
    $this->assertDatabaseMissing('order_deliveries', ['order_id' => $order->getKey()]);

    Notification::fake();
    $deliveryNote = 'The photo presets are ready. Download instructions are in the order conversation.';
    $this->actingAs($seller)
        ->post(route('seller.orders.deliver', ['uuid' => $order->uuid]), [
            'delivery_note' => $deliveryNote,
        ])
        ->assertRedirect(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');
    Notification::assertSentTo($buyer, MarketplaceOrderDelivered::class);

    $this->assertDatabaseHas('order_deliveries', [
        'order_id' => $order->getKey(),
        'seller_id' => $seller->getKey(),
        'delivery_note' => $deliveryNote,
    ]);
    $this->assertDatabaseHas('order_state_transitions', [
        'order_id' => $order->getKey(),
        'from_state' => OrderStatus::Paid->value,
        'to_state' => OrderStatus::AwaitingBuyerConfirmation->value,
        'actor_type' => 'seller',
        'actor_id' => $seller->getKey(),
        'reason_code' => 'seller_marked_order_delivered',
    ]);
    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingBuyerConfirmation)
        ->and($order->fresh()->fulfillment_state)->toBe('awaiting_buyer_confirmation')
        ->and($order->items()->value('status'))->toBe('delivered')
        ->and($order->hold->fresh()->status)->toBe(HoldStatus::Held);

    $this->actingAs($seller)
        ->from(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->post(route('seller.orders.deliver', ['uuid' => $order->uuid]), [
            'delivery_note' => 'A duplicate delivery claim must be rejected.',
        ])
        ->assertSessionHasErrors('order');
    $this->assertDatabaseCount('order_deliveries', 1);

    $this->actingAs($buyer)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('The seller marked this order as delivered.')
        ->assertSeeText($deliveryNote)
        ->assertSeeText('Confirm delivery and release payment')
        ->assertDontSeeText('Mark as delivered');

    $this->actingAs($buyer)
        ->post(route('marketplace.order.complete', ['uuid' => $order->uuid]))
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    $sellerAccount = WalletAccount::query()
        ->where('owner_type', $product->seller->getMorphClass())
        ->where('owner_id', $product->seller_id)
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'USD')
        ->firstOrFail();
    $holdAccount = WalletAccount::query()->where('code', 'order_hold:USD')->firstOrFail();
    $hold = OrderHold::query()->where('order_id', $order->getKey())->firstOrFail();

    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
    expect($hold->status)->toBe(HoldStatus::Released);
    expect(BigDecimal::of($sellerAccount->ledger_balance)->compareTo('90'))->toBe(0);
    expect(BigDecimal::of($holdAccount->ledger_balance)->compareTo('0'))->toBe(0);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.refund', ['uuid' => $order->uuid]))
        ->assertSessionHasErrors('order');

    $this->actingAs($buyer)
        ->post(route('marketplace.order.complete', ['uuid' => $order->uuid]))
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]));

    $this->assertDatabaseCount('wallet_transactions', 3);
});

it('lets a buyer report the order seller with a reusable marketplace reason', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    $seller = User::query()->findOrFail($product->seller_id);
    $otherSeller = User::factory()->create();
    fundWalletCheckoutAccount($buyer, '1000.00');
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);

    $this->actingAs($buyer)
        ->get(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Report seller')
        ->assertSee('seller-report-modal', false)
        ->assertSeeText(SellerReportReason::NonDelivery->label())
        ->assertSeeText(SellerReportReason::NonDelivery->description());

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reports.store', ['uuid' => $order->uuid]), [
            'reason' => SellerReportReason::NonDelivery->value,
            'details' => 'The seller did not send the purchased item.',
            'seller_id' => $otherSeller->getKey(),
            'context' => SellerReportContext::P2p->value,
        ])
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('seller_reports', [
        'reporter_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'context' => SellerReportContext::Marketplace->value,
        'context_id' => $order->getKey(),
        'reason' => SellerReportReason::NonDelivery->value,
        'details' => 'The seller did not send the purchased item.',
    ]);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reports.store', ['uuid' => $order->uuid]), [
            'reason' => SellerReportReason::FraudOrScam->value,
        ])
        ->assertRedirect(route('marketplace.order.show', ['uuid' => $order->uuid]));

    $this->assertDatabaseCount('seller_reports', 1);
});

it('rejects invalid seller report reasons and reports from non-buyers', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);
    configureInternalWalletCheckout();

    [$product, $variant] = prepareWalletCheckoutListing();
    $buyer = User::factory()->create();
    $seller = User::query()->findOrFail($product->seller_id);
    fundWalletCheckoutAccount($buyer, '1000.00');
    $order = placeWalletCheckoutOrder($buyer, $product, $variant);

    $this->actingAs($buyer)
        ->post(route('marketplace.order.reports.store', ['uuid' => $order->uuid]), [
            'reason' => 'not_a_report_reason',
        ])
        ->assertSessionHasErrors(['reason' => 'The selected reason is invalid.']);

    $this->actingAs($seller)
        ->post(route('marketplace.order.reports.store', ['uuid' => $order->uuid]), [
            'reason' => SellerReportReason::FraudOrScam->value,
        ])
        ->assertNotFound();

    $order->forceFill(['status' => OrderStatus::PendingPayment])->save();
    $this->actingAs($buyer)
        ->post(route('marketplace.order.reports.store', ['uuid' => $order->uuid]), [
            'reason' => SellerReportReason::FraudOrScam->value,
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('seller_reports', 0);
});
