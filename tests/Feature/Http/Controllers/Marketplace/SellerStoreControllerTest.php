<?php

use App\Livewire\Marketplace\Storefront;
use App\Models\MarketplaceConversation;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows an active seller storefront and its public listings to guests', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();

    $this->get(route('store.show', ['slug' => $merchant->slug]))
        ->assertOk()
        ->assertSeeText($merchant->store_name)
        ->assertSeeText($merchant->user->name)
        ->assertSeeText($product->title)
        ->assertSeeText('Sign in to follow')
        ->assertSeeText('Sign in to message')
        ->assertDontSeeText('Storefront coming soon')
        ->assertSee('aria-label="Verified seller"', false);
});

it('falls back to the seller name when the store name is empty', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $sellerName = $merchant->user->name;
    $merchant->forceFill(['store_name' => ''])->save();

    $this->get(route('store.show', ['slug' => $merchant->slug]))
        ->assertOk()
        ->assertSeeText($sellerName)
        ->assertSee('<title>'.$sellerName.' | '.config('app.name').'</title>', false);
});

it('filters listings by seller, search, and category', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $otherSeller = User::factory()->create();
    $otherSellerProduct = $product->replicate();
    $otherSellerProduct->forceFill([
        'uuid' => (string) Str::uuid(),
        'seller_id' => $otherSeller->getKey(),
        'slug' => 'instagram-account-from-another-seller',
        'title' => 'Instagram account from another seller',
    ])->save();

    $component = Livewire::test(Storefront::class, ['merchant' => $merchant])
        ->assertDontSeeText($otherSellerProduct->title)
        ->set('search', 'Instagram')
        ->assertSeeText($product->title)
        ->assertDontSeeText($otherSellerProduct->title)
        ->set('search', '')
        ->set('category', $product->category->slug)
        ->assertSeeText($product->title)
        ->assertSeeText('Creator account with engaged audience')
        ->assertDontSeeText('Desktop utility bundle, 12 months');

    expect($component->get('category'))->toBe($product->category->slug);
});

it('shows eligible reviews with their order status and escaped feedback', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $seller = $merchant->user;

    foreach ([
        ['Completed Buyer', 'completed', null, 'A verified completed-order review.'],
        ['Canceled Buyer', 'refunded', 'buyer_canceled_before_fulfillment', "<script>alert('x')</script>"],
    ] as [$buyerName, $orderStatus, $cancelReason, $comment]) {
        $buyer = User::factory()->create(['name' => $buyerName]);
        $order = Order::query()->forceCreate([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'STORE-'.Str::upper(Str::random(10)),
            'buyer_id' => $buyer->getKey(),
            'seller_id' => $seller->getKey(),
            'status' => $orderStatus,
            'currency_code' => 'USD',
            'subtotal' => '100.00',
            'total' => '100.00',
            'idempotency_key' => (string) Str::uuid(),
            'completed_at' => $orderStatus === 'completed' ? now() : null,
            'cancel_reason' => $cancelReason,
        ]);

        OrderReview::query()->forceCreate([
            'order_id' => $order->getKey(),
            'product_id' => $product->getKey(),
            'seller_id' => $seller->getKey(),
            'reviewer_id' => $buyer->getKey(),
            'rating' => 5,
            'comment' => $comment,
            'is_verified_purchase' => true,
            'is_visible' => true,
        ]);
    }

    Livewire::test(Storefront::class, ['merchant' => $merchant])
        ->call('setTab', 'reviews')
        ->assertSeeText('Completed order')
        ->assertSeeText('Canceled order')
        ->assertSee('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', false)
        ->assertDontSee("<script>alert('x')</script>", false)
        ->call('setTab', 'about')
        ->assertSeeText('About '.$merchant->store_name);
});

it('allows the seller to preview an inactive store but hides it from other users', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $merchant->forceFill(['status' => 'draft'])->save();

    $this->actingAs($merchant->user)
        ->get(route('store.show', ['slug' => $merchant->slug]))
        ->assertOk()
        ->assertSeeText('Your storefront')
        ->assertSeeText('Private preview')
        ->assertSeeText($product->title);

    $this->actingAs(User::factory()->create())
        ->get(route('store.show', ['slug' => $merchant->slug]))
        ->assertNotFound();
});

it('persists and removes a seller follow from the storefront', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $buyer = User::factory()->create();

    $component = Livewire::actingAs($buyer)
        ->test(Storefront::class, ['merchant' => $merchant])
        ->call('toggleFollow')
        ->assertSeeText('Following');

    $this->assertDatabaseHas('seller_follows', [
        'user_id' => $buyer->getKey(),
        'seller_profile_id' => $merchant->getKey(),
    ]);

    $component->call('toggleFollow');

    $this->assertDatabaseMissing('seller_follows', [
        'user_id' => $buyer->getKey(),
        'seller_profile_id' => $merchant->getKey(),
    ]);
});

it('starts a direct message with the seller from the storefront', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $buyer = User::factory()->create();

    $component = Livewire::actingAs($buyer)
        ->test(Storefront::class, ['merchant' => $merchant])
        ->call('messageSeller');

    $conversation = MarketplaceConversation::query()
        ->where('buyer_id', $buyer->getKey())
        ->where('seller_id', $merchant->user_id)
        ->firstOrFail();

    $component->assertRedirect(route('messages', [
        'thread' => 'c:'.$conversation->public_id,
    ]));

    $this->assertDatabaseHas('marketplace_conversations', [
        'id' => $conversation->getKey(),
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $merchant->user_id,
        'order_id' => null,
    ]);
});

it('does not expose a suspended seller storefront', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $merchant = $product->seller()->firstOrFail()->sellerProfile()->firstOrFail();
    $merchant->forceFill(['status' => 'suspended'])->save();

    $this->get(route('store.show', ['slug' => $merchant->slug]))
        ->assertNotFound();
});
