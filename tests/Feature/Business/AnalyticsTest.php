<?php

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Livewire\Business\Analytics;
use App\Models\Category;
use App\Models\GiftCardOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use App\Support\Marketplace\MoneyFormatter;
use Carbon\CarbonInterface;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function createBusinessAnalyticsSeller(): User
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
        'store_name' => 'Analytics Store',
        'slug' => 'analytics-store-'.$seller->getKey(),
    ]);

    return $seller;
}

function createBusinessAnalyticsOrder(
    User $seller,
    User $buyer,
    string $orderNumber,
    OrderStatus $status = OrderStatus::Completed,
    string $currencyCode = 'USD',
    string $gross = '100.00',
    string $net = '90.00',
    ?CarbonInterface $createdAt = null,
    ?CarbonInterface $completedAt = null,
    string $source = 'marketplace',
): Order {
    $createdAt ??= now();
    $completedAt ??= $status === OrderStatus::Completed ? $createdAt : null;

    return Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => $orderNumber,
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'status' => $status,
        'payment_state' => $status === OrderStatus::PendingPayment ? 'unpaid' : 'paid',
        'fulfillment_state' => $status === OrderStatus::Completed ? 'completed' : 'not_started',
        'protection_mode' => 'internal_restricted',
        'currency_code' => $currencyCode,
        'subtotal' => $gross,
        'total' => $gross,
        'seller_gross' => $gross,
        'seller_fee' => '10.00',
        'seller_net' => $net,
        'idempotency_key' => (string) Str::uuid(),
        'metadata' => ['source' => $source],
        'created_at' => $createdAt,
        'completed_at' => $completedAt,
        'updated_at' => $createdAt,
    ]);
}

it('shows only this seller’s eligible marketplace sales and business listings', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessAnalyticsSeller();
    $otherSeller = createBusinessAnalyticsSeller();
    $buyer = User::factory()->create();

    createBusinessAnalyticsOrder($seller, $buyer, 'GL-ANA-1001');
    createBusinessAnalyticsOrder($otherSeller, $buyer, 'GL-ANA-1002', gross: '800.00', net: '720.00');
    createBusinessAnalyticsOrder($seller, $buyer, 'GL-ANA-1003', gross: '500.00', net: '450.00', source: 'gift_card');

    $freelanceCategory = Category::query()->create([
        'slug' => 'analytics-freelance-'.$seller->getKey(),
        'name' => 'Freelance work',
        'service_type' => ServiceType::Freelance->value,
    ]);
    $freelanceProduct = Product::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'seller_id' => $seller->getKey(),
        'category_id' => $freelanceCategory->getKey(),
        'slug' => 'analytics-freelance-product-'.$seller->getKey(),
        'title' => 'Freelance project',
        'price' => '300.00',
        'currency_code' => 'USD',
        'status' => 'active',
    ]);
    $freelanceOrder = createBusinessAnalyticsOrder($seller, $buyer, 'GL-ANA-1004', gross: '300.00', net: '270.00');
    OrderItem::query()->create([
        'order_id' => $freelanceOrder->getKey(),
        'product_id' => $freelanceProduct->getKey(),
        'title_snapshot' => 'Freelance project',
        'quantity' => 1,
        'unit_price' => '300.00',
        'line_total' => '300.00',
        'currency_code' => 'USD',
        'fulfillment_mode' => 'manual',
    ]);

    $analytics = Livewire::actingAs($seller)
        ->test(Analytics::class)
        ->assertSeeText('Business analytics')
        ->assertSeeText(MoneyFormatter::format('90.00', 'USD'))
        ->assertDontSeeText(MoneyFormatter::format('720.00', 'USD'))
        ->assertDontSeeText(MoneyFormatter::format('450.00', 'USD'))
        ->assertDontSeeText(MoneyFormatter::format('270.00', 'USD'))
        ->assertDontSeeText('Freelance project');

    expect((float) $analytics->viewData('netRevenue'))->toBe(90.0)
        ->and($analytics->viewData('completedOrderCount'))->toBe(1);
});

it('filters completed sales by the selected currency and date range', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessAnalyticsSeller();
    $buyer = User::factory()->create();

    createBusinessAnalyticsOrder($seller, $buyer, 'GL-ANA-2001');
    createBusinessAnalyticsOrder($seller, $buyer, 'GL-ANA-2002', currencyCode: 'NGN', gross: '500.00', net: '450.00');
    createBusinessAnalyticsOrder(
        $seller,
        $buyer,
        'GL-ANA-2003',
        gross: '200.00',
        net: '180.00',
        createdAt: now()->subDays(45),
        completedAt: now()->subDays(45),
    );

    Livewire::actingAs($seller)
        ->test(Analytics::class)
        ->assertSet('currency', 'NGN')
        ->set('currency', 'USD')
        ->set('period', '7')
        ->assertSet('currency', 'USD')
        ->assertSet('period', '7')
        ->assertSeeText(MoneyFormatter::format('90.00', 'USD'))
        ->assertDontSeeText(MoneyFormatter::format('180.00', 'USD'))
        ->set('currency', 'BTC')
        ->assertSet('currency', 'NGN')
        ->set('period', '999')
        ->assertSet('period', '30');
});

it('shows seller-owned story reach, follower growth, and gift-card earnings', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessAnalyticsSeller();
    $buyer = User::factory()->create();
    $follower = User::factory()->create();
    $profile = $seller->sellerProfile()->firstOrFail();
    $profile->sellerFollows()->create(['user_id' => $follower->getKey()]);

    $story = Story::query()->create([
        'user_id' => $seller->getKey(),
        'caption' => 'Launch week offer',
        'background' => 'linear-gradient(135deg,#16a34a,#065f09)',
        'expires_at' => now()->addHours(24),
    ]);
    StoryView::query()->create([
        'story_id' => $story->getKey(),
        'user_id' => $buyer->getKey(),
        'viewed_at' => now(),
    ]);

    $order = createBusinessAnalyticsOrder($seller, $buyer, 'GL-ANA-3001', source: 'gift_card');
    $orderItem = OrderItem::query()->create([
        'order_id' => $order->getKey(),
        'title_snapshot' => 'Gift card order',
        'quantity' => 1,
        'unit_price' => '100.00',
        'line_total' => '100.00',
        'currency_code' => 'USD',
        'fulfillment_mode' => 'manual',
    ]);
    GiftCardOrder::query()->create([
        'order_item_id' => $orderItem->getKey(),
        'brand_name' => 'Example Brand',
        'card_type' => 'ecode',
        'card_currency' => 'USD',
        'card_amount' => '100.00',
        'rate' => '1.00000000',
        'pay_currency' => 'USD',
        'fee_amount' => '0.00',
    ]);

    $analytics = Livewire::actingAs($seller)
        ->test(Analytics::class)
        ->assertSeeText('Stories and promotions')
        ->assertSeeText('Launch week offer')
        ->assertSeeText('Store followers')
        ->assertSeeText('Gift-card selling')
        ->assertSeeText(MoneyFormatter::format('90.00', 'USD'));

    expect($analytics->viewData('storyViews'))->toBe(1)
        ->and($analytics->viewData('followerCount'))->toBe(1)
        ->and($analytics->viewData('newFollowers'))->toBe(1)
        ->and($analytics->viewData('giftCardOrderCount'))->toBe(1);
});

it('requires authentication to open business analytics', function (): void {
    $this->get(route('seller.analytics'))
        ->assertRedirect(route('login'));
});
