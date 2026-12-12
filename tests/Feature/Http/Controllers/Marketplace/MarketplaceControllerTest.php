<?php

use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('renders seller profile details and verified status on a listing page', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $seller = $product->seller()->firstOrFail();
    $merchant = $seller->sellerProfile()->firstOrFail();
    $buyer = User::factory()->create();
    $buyer->favoriteProducts()->attach($product->id);

    $this->actingAs($buyer)
        ->get(route('marketplace.show', ['slug' => $product->slug]))
        ->assertOk()
        ->assertSeeText($seller->name)
        ->assertSeeText('Completed sales')
        ->assertSeeText('Success rate')
        ->assertSeeText('Buyer reviews')
        ->assertSeeText('Visit store')
        ->assertSee(route('store.show', ['slug' => $merchant->slug]), false)
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('aria-label="Verified seller"', false);

    expect($merchant->is_verified)->toBeTrue();
});

it('renders the Livewire marketplace listing browser', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $this->get(route('marketplace.index'))
        ->assertOk()
        ->assertSee('wire:name="marketplace.listing-browser"', false)
        ->assertSee('wire:model.live.debounce.400ms="search"', false);
});

it('renders a saved listing as favorited in the marketplace index', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $user = User::factory()->create();
    $user->favoriteProducts()->attach($product->id);

    $this->actingAs($user)
        ->get(route('marketplace.index', ['platform' => 'Instagram']))
        ->assertOk()
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('Remove from favorites');
});

it('shows only visible reviews from verified completed purchases', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()
        ->where('slug', 'instagram-business-account-established-audience')
        ->firstOrFail();
    $seller = $product->seller()->firstOrFail();

    $createReview = function (
        string $buyerName,
        string $comment,
        int $rating,
        bool $isVisible,
        bool $isVerifiedPurchase,
        string $orderStatus = 'completed',
        ?string $sellerReply = null,
    ) use ($product, $seller): void {
        $buyer = User::factory()->create(['name' => $buyerName]);
        $order = Order::query()->forceCreate([
            'uuid' => (string) Str::uuid(),
            'order_number' => 'TEST-'.Str::upper(Str::random(10)),
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'status' => $orderStatus,
            'currency_code' => 'USD',
            'subtotal' => '100.00',
            'total' => '100.00',
            'idempotency_key' => (string) Str::uuid(),
            'completed_at' => $orderStatus === 'completed' ? now() : null,
        ]);

        OrderReview::query()->forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'reviewer_id' => $buyer->id,
            'rating' => $rating,
            'comment' => $comment,
            'seller_reply' => $sellerReply,
            'is_visible' => $isVisible,
            'is_verified_purchase' => $isVerifiedPurchase,
        ]);
    };

    $createReview('Amina Johnson', 'A helpful and quick handover.', 5, true, true, 'completed', 'Thank you, Amina.');
    $createReview('Daniel Moore', "<script>alert('x')</script>", 4, true, true);
    $createReview('Hidden Buyer', 'Hidden feedback must stay hidden.', 1, false, true);
    $createReview('Unverified Buyer', 'Unverified feedback must stay hidden.', 2, true, false);
    $createReview('Pending Buyer', 'Pending order feedback must stay hidden.', 3, true, true, 'pending_payment');

    $this->get(route('marketplace.show', ['slug' => $product->slug]))
        ->assertOk()
        ->assertSeeText('A helpful and quick handover.')
        ->assertSeeText('Amina J.')
        ->assertSeeText('Thank you, Amina.')
        ->assertSee('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', false)
        ->assertDontSee('Hidden feedback must stay hidden.', false)
        ->assertDontSee('Unverified feedback must stay hidden.', false)
        ->assertDontSee('Pending order feedback must stay hidden.', false)
        ->assertDontSee("<script>alert('x')</script>", false);
});
