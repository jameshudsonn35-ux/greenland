<?php

use App\Enums\OrderStatus;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Str;

function createOrderHistoryFixture(
    User $buyer,
    string $orderNumber,
    string $source,
    string $fulfillmentMode,
    string $title,
): Order {
    $order = Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => $orderNumber,
        'buyer_id' => $buyer->getKey(),
        'status' => OrderStatus::Paid,
        'payment_state' => 'paid',
        'currency_code' => 'USD',
        'subtotal' => '25.00',
        'total' => '25.00',
        'idempotency_key' => (string) Str::uuid(),
        'metadata' => ['source' => $source],
    ]);

    OrderItem::query()->create([
        'order_id' => $order->getKey(),
        'title_snapshot' => $title,
        'quantity' => 1,
        'unit_price' => '25.00',
        'line_total' => '25.00',
        'currency_code' => 'USD',
        'fulfillment_mode' => $fulfillmentMode,
    ]);

    return $order;
}

beforeEach(function (): void {
    Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);
});

test('the order history is behind the authenticated app routes', function (): void {
    $this->get(route('orders'))->assertRedirect(route('login'));
});

test('buyers only see their own shared orders and order items', function (): void {
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();

    $visibleOrder = createOrderHistoryFixture($buyer, 'GL-HISTORY-1001', 'marketplace', 'manual', 'Visible marketplace item');
    createOrderHistoryFixture($otherBuyer, 'GL-HISTORY-1002', 'marketplace', 'manual', 'Private marketplace item');

    $this->actingAs($buyer)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('My orders')
        ->assertSee($visibleOrder->order_number)
        ->assertSee('Visible marketplace item')
        ->assertDontSee('GL-HISTORY-1002')
        ->assertDontSee('Private marketplace item');
});

test('order type tabs filter the shared order list by service category', function (): void {
    $buyer = User::factory()->create();

    createOrderHistoryFixture($buyer, 'GL-HISTORY-2001', 'marketplace', 'manual', 'Marketplace listing');
    $boostOrder = createOrderHistoryFixture($buyer, 'GL-HISTORY-2002', 'boost', 'provider_api', 'Instagram followers');

    $this->actingAs($buyer)
        ->get(route('orders', ['type' => 'boost']))
        ->assertOk()
        ->assertSee($boostOrder->order_number)
        ->assertSee('Instagram followers')
        ->assertDontSee('Marketplace listing');
});
