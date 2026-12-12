<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use App\Notifications\MarketplaceOrderMessageReceived;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function createCustomerOrdersDeskSeller(): User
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
        'store_name' => 'Order Desk Store',
        'slug' => 'order-desk-'.$seller->getKey(),
    ]);

    return $seller;
}

function createCustomerOrdersDeskOrder(
    User $seller,
    User $buyer,
    string $orderNumber,
    string $source = 'marketplace',
    OrderStatus $status = OrderStatus::Paid,
): Order {
    $order = Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => $orderNumber,
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'status' => $status,
        'payment_state' => $status === OrderStatus::PendingPayment ? 'unpaid' : 'paid',
        'fulfillment_state' => 'not_started',
        'protection_mode' => 'internal_restricted',
        'currency_code' => 'USD',
        'subtotal' => '25.00',
        'total' => '25.00',
        'seller_gross' => '25.00',
        'seller_fee' => '2.50',
        'seller_net' => '22.50',
        'idempotency_key' => (string) Str::uuid(),
        'metadata' => ['source' => $source],
    ]);

    OrderItem::query()->create([
        'order_id' => $order->getKey(),
        'title_snapshot' => 'Marketplace service setup',
        'quantity' => 1,
        'unit_price' => '25.00',
        'line_total' => '25.00',
        'currency_code' => 'USD',
        'fulfillment_mode' => 'manual',
    ]);

    return $order;
}

it('lists only the seller’s marketplace orders and applies status and search filters', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createCustomerOrdersDeskSeller();
    $buyer = User::factory()->create(['name' => 'Marketplace Buyer']);
    $otherSeller = createCustomerOrdersDeskSeller();
    $visibleOrder = createCustomerOrdersDeskOrder($seller, $buyer, 'GL-DESK-1001');
    createCustomerOrdersDeskOrder($seller, $buyer, 'GL-DESK-1002', 'gift_card');
    createCustomerOrdersDeskOrder($otherSeller, $buyer, 'GL-DESK-1003');
    createCustomerOrdersDeskOrder($seller, $buyer, 'GL-DESK-1004', 'marketplace', OrderStatus::PendingPayment);

    $this->actingAs($seller)
        ->get(route('seller.orders.index'))
        ->assertOk()
        ->assertSeeText('Customer orders')
        ->assertSeeText($visibleOrder->order_number)
        ->assertSeeText('Marketplace service setup')
        ->assertDontSeeText('GL-DESK-1002')
        ->assertDontSeeText('GL-DESK-1003')
        ->assertDontSeeText('GL-DESK-1004');

    $this->actingAs($seller)
        ->get(route('seller.dashboard'))
        ->assertOk()
        ->assertSee(route('seller.orders.show', ['uuid' => $visibleOrder->uuid]), false)
        ->assertDontSeeText('GL-DESK-1002');

    $this->actingAs($seller)
        ->get(route('seller.orders.index', ['status' => 'awaiting_response', 'q' => 'GL-DESK-1001']))
        ->assertOk()
        ->assertSeeText('GL-DESK-1001')
        ->assertDontSeeText('GL-DESK-1002');
});

it('lets the order owner reply from the business detail page and hides another seller’s order', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createCustomerOrdersDeskSeller();
    $otherSeller = createCustomerOrdersDeskSeller();
    $buyer = User::factory()->create();
    $order = createCustomerOrdersDeskOrder($seller, $buyer, 'GL-DESK-2001');
    Notification::fake();

    $this->actingAs($seller)
        ->get(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->assertOk()
        ->assertSeeText('Your buyer')
        ->assertSeeText('Reply to your customer')
        ->assertSee(route('seller.orders.messages.store', ['uuid' => $order->uuid]), false);

    $this->actingAs($otherSeller)
        ->get(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->assertNotFound();

    $this->actingAs($otherSeller)
        ->post(route('seller.orders.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'This reply must not be stored.',
        ])
        ->assertNotFound();

    $this->actingAs($otherSeller)
        ->post(route('seller.orders.deliver', ['uuid' => $order->uuid]), [
            'delivery_note' => 'This delivery claim must not be stored.',
        ])
        ->assertNotFound();

    $this->assertDatabaseMissing('order_messages', [
        'order_id' => $order->getKey(),
        'body' => 'This reply must not be stored.',
    ]);
    $this->assertDatabaseMissing('order_deliveries', [
        'order_id' => $order->getKey(),
        'delivery_note' => 'This delivery claim must not be stored.',
    ]);

    $this->actingAs($seller)
        ->post(route('seller.orders.messages.store', ['uuid' => $order->uuid]), [
            'body' => 'I have received your order and will share an update here.',
        ])
        ->assertRedirect(route('seller.orders.show', ['uuid' => $order->uuid]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('order_messages', [
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'I have received your order and will share an update here.',
        'is_internal' => false,
    ]);

    Notification::assertSentTo($buyer, MarketplaceOrderMessageReceived::class);
});
