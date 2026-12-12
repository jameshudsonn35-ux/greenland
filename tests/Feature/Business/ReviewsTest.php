<?php

use App\Enums\OrderStatus;
use App\Livewire\Business\Reviews as BusinessReviews;
use App\Livewire\Marketplace\Storefront;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function createBusinessReviewsSeller(): User
{
    $seller = User::factory()->create();
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();

    SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => $price->amount,
        'commission_rate_snapshot' => $plan->commission_rate,
        'plan_version' => $plan->version,
    ]);

    $seller->sellerProfile()->create([
        'store_name' => 'Review Desk Store',
        'slug' => 'review-desk-'.$seller->getKey(),
    ]);

    return $seller;
}

function createBusinessReviewsOrder(
    User $seller,
    User $buyer,
    string $orderNumber,
    OrderStatus $status = OrderStatus::Completed,
    ?string $cancelReason = null,
): Order {
    return Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => $orderNumber,
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'status' => $status,
        'payment_state' => 'paid',
        'fulfillment_state' => $status === OrderStatus::Completed ? 'completed' : 'not_started',
        'protection_mode' => 'internal_restricted',
        'currency_code' => 'USD',
        'subtotal' => '25.00',
        'total' => '25.00',
        'seller_gross' => '25.00',
        'seller_fee' => '2.50',
        'seller_net' => '22.50',
        'idempotency_key' => (string) Str::uuid(),
        'metadata' => ['source' => 'marketplace'],
        'completed_at' => $status === OrderStatus::Completed ? now() : null,
        'cancel_reason' => $cancelReason,
    ]);
}

function createBusinessOrderReview(
    Order $order,
    User $seller,
    User $reviewer,
    array $attributes = [],
): OrderReview {
    return OrderReview::query()->forceCreate(array_merge([
        'order_id' => $order->getKey(),
        'seller_id' => $seller->getKey(),
        'reviewer_id' => $reviewer->getKey(),
        'rating' => 5,
        'comment' => 'A helpful seller and a smooth order.',
        'is_verified_purchase' => true,
        'is_visible' => true,
    ], $attributes));
}

it('shows only this seller’s public verified reviews from eligible orders', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessReviewsSeller();
    $otherSeller = createBusinessReviewsSeller();
    $completedBuyer = User::factory()->create(['name' => 'Completed Customer']);
    $canceledBuyer = User::factory()->create(['name' => 'Canceled Customer']);
    $otherBuyer = User::factory()->create();
    $completedOrder = createBusinessReviewsOrder($seller, $completedBuyer, 'GL-REV-1001');
    $canceledOrder = createBusinessReviewsOrder(
        $seller,
        $canceledBuyer,
        'GL-REV-1002',
        OrderStatus::Refunded,
        'buyer_canceled_before_fulfillment',
    );
    $otherSellerOrder = createBusinessReviewsOrder($otherSeller, $otherBuyer, 'GL-REV-1003');
    $ineligibleBuyer = User::factory()->create();
    $ineligibleOrder = createBusinessReviewsOrder($seller, $ineligibleBuyer, 'GL-REV-1004', OrderStatus::Paid);

    createBusinessOrderReview($completedOrder, $seller, $completedBuyer, [
        'comment' => 'Visible completed-order review.',
    ]);
    createBusinessOrderReview($canceledOrder, $seller, $canceledBuyer, [
        'comment' => 'Eligible pre-fulfillment cancellation review.',
    ]);
    createBusinessOrderReview($otherSellerOrder, $otherSeller, $otherBuyer, [
        'comment' => 'Review belonging to a different seller.',
    ]);
    createBusinessOrderReview($ineligibleOrder, $seller, $ineligibleBuyer, [
        'comment' => 'Review from an unfinished order.',
    ]);

    $hiddenBuyer = User::factory()->create();
    $hiddenOrder = createBusinessReviewsOrder($seller, $hiddenBuyer, 'GL-REV-1005');
    createBusinessOrderReview($hiddenOrder, $seller, $hiddenBuyer, [
        'comment' => 'Hidden review.',
        'is_visible' => false,
    ]);

    $unverifiedBuyer = User::factory()->create();
    $unverifiedOrder = createBusinessReviewsOrder($seller, $unverifiedBuyer, 'GL-REV-1006');
    createBusinessOrderReview($unverifiedOrder, $seller, $unverifiedBuyer, [
        'comment' => 'Unverified review.',
        'is_verified_purchase' => false,
    ]);

    $this->get(route('seller.reviews.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($seller)
        ->get(route('seller.reviews.index'))
        ->assertOk()
        ->assertSeeText('Customer reviews')
        ->assertSeeText('Visible completed-order review.')
        ->assertSeeText('Eligible pre-fulfillment cancellation review.')
        ->assertSeeText('Canceled before fulfillment')
        ->assertDontSeeText('Review belonging to a different seller.')
        ->assertDontSeeText('Review from an unfinished order.')
        ->assertDontSeeText('Hidden review.')
        ->assertDontSeeText('Unverified review.');
});

it('filters reviews by rating, reply status, and search text', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessReviewsSeller();
    $repliedBuyer = User::factory()->create(['name' => 'Jordan Customer']);
    $pendingBuyer = User::factory()->create(['name' => 'Taylor Customer']);
    $repliedOrder = createBusinessReviewsOrder($seller, $repliedBuyer, 'GL-REV-2001');
    $pendingOrder = createBusinessReviewsOrder($seller, $pendingBuyer, 'GL-REV-2002');

    createBusinessOrderReview($repliedOrder, $seller, $repliedBuyer, [
        'rating' => 5,
        'comment' => 'Very helpful service.',
        'seller_reply' => 'Thank you for the kind words.',
        'replied_at' => now(),
    ]);
    createBusinessOrderReview($pendingOrder, $seller, $pendingBuyer, [
        'rating' => 3,
        'comment' => 'The delivery took longer than expected.',
    ]);

    Livewire::actingAs($seller)
        ->test(BusinessReviews::class)
        ->assertSeeText('Very helpful service.')
        ->assertSeeText('The delivery took longer than expected.')
        ->assertSeeText('4.0')
        ->set('rating', '5')
        ->assertSeeText('Very helpful service.')
        ->assertDontSeeText('The delivery took longer than expected.')
        ->set('rating', 'all')
        ->set('replyStatus', 'pending')
        ->assertSeeText('The delivery took longer than expected.')
        ->assertDontSeeText('Very helpful service.')
        ->set('replyStatus', 'all')
        ->set('search', 'delivery took longer')
        ->assertSeeText('The delivery took longer than expected.')
        ->assertDontSeeText('Very helpful service.');
});

it('shows the designed empty state when the seller has no reviews', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessReviewsSeller();

    Livewire::actingAs($seller)
        ->test(BusinessReviews::class)
        ->assertSeeText('No customer reviews yet')
        ->assertSeeText('Verified feedback from completed or eligible canceled orders will appear here.')
        ->assertSeeText('View storefront');
});

it('publishes a seller response for the seller’s own review', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessReviewsSeller();
    $buyer = User::factory()->create();
    $order = createBusinessReviewsOrder($seller, $buyer, 'GL-REV-3001');
    $review = createBusinessOrderReview($order, $seller, $buyer);

    Livewire::actingAs($seller)
        ->test(BusinessReviews::class)
        ->call('startReply', $review->getKey())
        ->set('replyText', '  Thanks for your feedback.  ')
        ->call('saveReply')
        ->assertHasNoErrors();

    expect($review->fresh()->seller_reply)->toBe('Thanks for your feedback.')
        ->and($review->fresh()->replied_at)->not->toBeNull();

    Livewire::actingAs($seller)
        ->test(Storefront::class, ['merchant' => $seller->sellerProfile()->firstOrFail()])
        ->call('setTab', 'reviews')
        ->assertSeeText('Thanks for your feedback.');
});

it('requires a non-empty seller response before publishing', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessReviewsSeller();
    $buyer = User::factory()->create();
    $order = createBusinessReviewsOrder($seller, $buyer, 'GL-REV-4001');
    $review = createBusinessOrderReview($order, $seller, $buyer);

    Livewire::actingAs($seller)
        ->test(BusinessReviews::class)
        ->call('startReply', $review->getKey())
        ->set('replyText', '   ')
        ->call('saveReply')
        ->assertHasErrors(['replyText' => 'required'])
        ->assertSeeText('Write a response before publishing.');

    expect($review->fresh()->seller_reply)->toBeNull()
        ->and($review->fresh()->replied_at)->toBeNull();
});

it('does not let a seller reply to another seller’s review', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessReviewsSeller();
    $otherSeller = createBusinessReviewsSeller();
    $buyer = User::factory()->create();
    $order = createBusinessReviewsOrder($otherSeller, $buyer, 'GL-REV-5001');
    $review = createBusinessOrderReview($order, $otherSeller, $buyer);

    Livewire::actingAs($seller)
        ->test(BusinessReviews::class)
        ->call('startReply', $review->getKey())
        ->assertNotFound();

    expect($review->fresh()->seller_reply)->toBeNull();
});
