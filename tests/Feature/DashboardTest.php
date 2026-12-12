<?php

use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Currency;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create(['name' => 'Maya Greenland']);
    DB::table('categories')->insert([
        'slug' => 'digital-design',
        'name' => 'Digital design',
        'service_type' => 'marketplace_listing',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk()
        ->assertSee('Welcome back, Maya')
        ->assertSee('Available balance')
        ->assertSee('Add funds')
        ->assertSee('Wallet balance')
        ->assertSee('Quick actions')
        ->assertSee('Recent orders')
        ->assertSee('Browse categories')
        ->assertSee('Digital design')
        ->assertDontSee('Services across Greenland')
        ->assertSee('Become a merchant')
        ->assertSee('href="'.route('seller.onboarding').'"', false)
        ->assertDontSee('Seller stories')
        ->assertDontSee('Active orders');
});

test('dashboard quick action images use the request host when app url differs', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('http://127.0.0.1:8000/dashboard');

    $response->assertOk()
        ->assertSee('src="http://127.0.0.1:8000/storage/service/wallet.png"', false);
});

test('the dashboard shows only the signed-in buyer’s orders with status colors', function () {
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);

    $createOrder = function (User $owner, string $number, string $title, OrderStatus $status, string $key): string {
        $now = now();
        $uuid = (string) Str::uuid();
        $orderId = DB::table('orders')->insertGetId([
            'uuid' => $uuid,
            'order_number' => $number,
            'buyer_id' => $owner->getKey(),
            'status' => $status->value,
            'currency_code' => 'USD',
            'subtotal' => '12.50',
            'total' => '12.50',
            'idempotency_key' => $key,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'title_snapshot' => $title,
            'quantity' => 1,
            'unit_price' => '12.50',
            'line_total' => '12.50',
            'currency_code' => 'USD',
            'fulfillment_mode' => 'manual',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    };

    $marketplaceOrderUuid = $createOrder($buyer, 'DASH-001', 'Active service order', OrderStatus::Paid, 'dashboard-active-order');
    $createOrder($buyer, 'DASH-002', 'Completed service order', OrderStatus::Completed, 'dashboard-completed-order');
    $createOrder($otherBuyer, 'DASH-003', 'Other buyer order', OrderStatus::Completed, 'dashboard-other-order');

    $this->actingAs($buyer);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Active service order')
        ->assertSee('Completed service order')
        ->assertSee('$12.50')
        ->assertSee('bg-info-soft text-info-ink">Paid', false)
        ->assertSee('bg-success-soft text-success-ink">Completed', false)
        ->assertSee(route('marketplace.order.show', ['uuid' => $marketplaceOrderUuid]), false)
        ->assertDontSee('Other buyer order')
        ->assertDontSee('Active orders');
});

test('buyers see current announcements and top merchants without unsafe announcement links', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create(['name' => 'North Shop Owner']);
    $seller->is_seller = true;
    $seller->save();

    $merchant = SellerProfile::query()->create([
        'user_id' => $seller->getKey(),
        'store_name' => 'North Shop',
        'slug' => 'north-shop',
        'avg_rating' => '4.90',
        'reviews_count' => 12,
        'completed_orders_count' => 30,
    ]);
    $merchant->status = 'active';
    $merchant->is_verified = true;
    $merchant->save();

    Announcement::query()->create([
        'title' => 'Service availability update',
        'body' => 'Some services may be briefly unavailable.',
        'type' => 'info',
        'audience' => 'users',
        'cta_label' => 'Read the update',
        'cta_url' => 'javascript:alert(1)',
        'is_dismissible' => true,
        'is_active' => true,
    ]);

    $this->actingAs($buyer);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Service availability update')
        ->assertSee('Some services may be briefly unavailable.')
        ->assertDontSee('Read the update')
        ->assertSee('Top merchants')
        ->assertSee('North Shop')
        ->assertSee('Become a merchant');
});

test('existing merchants do not see the buyer merchant invitation', function () {
    $seller = User::factory()->create();
    $seller->is_seller = true;
    $seller->save();

    $this->actingAs($seller)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Become a merchant');
});
