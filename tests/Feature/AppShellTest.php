<?php

use App\Enums\OrderMessageSenderType;
use App\Enums\WalletAccountType;
use App\Models\Currency;
use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\SellerBalance;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('authenticated dashboard renders the responsive application shell', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('id="app-sidebar"', false)
        ->assertSee('id="app-search-results"', false)
        ->assertSee('aria-controls="app-nav-group-1"', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('aria-label="Mobile navigation"', false)
        ->assertSee('Notifications')
        ->assertSee('Toggle dark mode')
        ->assertSee('Wallet')
        ->assertSee('Support')
        ->assertSee('Personal')
        ->assertSee('Grow with Greenland');
});

test('every configured app navigation destination has a registered route', function () {
    foreach (config('greenland.app_shell.navigation') as $groups) {
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                expect(Route::has($item['route']))->toBeTrue("Missing route: {$item['route']}");
            }
        }
    }
});

test('website request highlights only the website development navigation item', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $response = $this->actingAs($user)->get(route('websites.request'));

    $response->assertOk();

    preg_match('/<nav\b(?=[^>]*aria-label="Workspace navigation")[^>]*>.*?<\/nav>/s', $response->getContent(), $navigationMarkup);
    preg_match_all('/<a\b[^>]*>/', $navigationMarkup[0] ?? '', $linkTags);

    $activeLinks = [];

    foreach ($linkTags[0] as $linkTag) {
        if (str_contains($linkTag, 'aria-current="page"')
            && preg_match('/\bhref="([^"]+)"/', $linkTag, $href) === 1) {
            $activeLinks[] = $href[1];
        }
    }

    expect($activeLinks)->toContain(route('websites.request'))
        ->and(in_array(route('websites.index'), $activeLinks, true))->toBeFalse();
});

test('public marketplace index renders the Livewire browser', function () {
    $this->get(route('marketplace.index'))
        ->assertOk()
        ->assertSee('Marketplace')
        ->assertSee('wire:name="marketplace.listing-browser"', false);
});

test('account menu renders the reusable avatar with a fallback for missing images', function () {
    $user = User::factory()->create([
        'name' => 'Sunday Tester',
        'email_verified_at' => now(),
        'avatar' => null,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('ST', false)
        ->assertSee('Sunday Tester')
        ->assertSee('Open account menu');
});

test('topbar counts unread marketplace and order messages without internal notes', function () {
    $currency = Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $conversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'A new service update',
    ]);
    $order = Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => 'GL-TEST-1002',
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'currency_code' => $currency->code,
        'subtotal' => '25.00000000',
        'total' => '25.00000000',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Seller->value,
        'body' => 'An order message',
    ]);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Staff->value,
        'body' => 'An internal note',
        'is_internal' => true,
    ]);

    $this->actingAs($buyer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('aria-label="2 unread messages"', false);
});

test('email verification alert follows the seeded setting', function () {
    Setting::query()->create([
        'key' => 'auth.email_verification_required',
        'value' => '1',
        'type' => 'boolean',
        'group' => 'security',
        'label' => 'Require Email Verification',
        'is_public' => false,
        'sort_order' => 1,
        'default_value' => '1',
    ]);
    $user = User::factory()->create([
        'email_verified_at' => null,
    ]);

    $this->actingAs($user)
        ->get('/settings/profile')
        ->assertOk()
        ->assertSee('Verify your email');
});

test('active sellers see business support in both workspaces', function () {
    $seller = User::factory()->create();
    $seller->forceFill(['is_seller' => true])->save();

    Livewire::actingAs($seller)
        ->test('app-sidebar')
        ->assertSet('workspace', 'personal')
        ->assertSee('Business')
        ->assertDontSee('Grow with Greenland')
        ->assertSee('Business support')
        ->assertSee('Contact support')
        ->assertSee(route('support.index'))
        ->call('switchWorkspace', 'business')
        ->assertSet('workspace', 'business')
        ->assertSee('Business overview')
        ->assertDontSee('Grow with Greenland')
        ->assertSee('Business support')
        ->assertSee('Contact support');
});

test('non-sellers cannot open the business workspace', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('app-sidebar')
        ->assertDontSee('Business overview')
        ->call('switchWorkspace', 'business')
        ->assertForbidden();
});

test('personal wallet summary displays only the authenticated user balance', function () {
    $currency = Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);
    $user = User::factory()->create();
    $user->forceFill(['display_currency' => $currency->code])->save();
    $otherUser = User::factory()->create();

    WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => $currency->code,
        'ledger_balance' => '1234.56000000',
    ]);
    WalletAccount::query()->create([
        'owner_type' => $otherUser->getMorphClass(),
        'owner_id' => $otherUser->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => $currency->code,
        'ledger_balance' => '9999.99000000',
    ]);

    Livewire::actingAs($user)
        ->test('app-wallet-summary', ['workspace' => 'personal'])
        ->assertSee('Wallet balance')
        ->assertSee('$1,234.56')
        ->assertDontSee('Available balance')
        ->assertDontSee('$9,999.99');
});

test('dashboard wallet summary shows the dashboard balance for the authenticated user', function () {
    $currency = Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);
    $user = User::factory()->create();
    $user->forceFill(['display_currency' => $currency->code])->save();

    WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => $currency->code,
        'ledger_balance' => '75.25000000',
    ]);

    Livewire::actingAs($user)
        ->test('dashboard-wallet-summary')
        ->assertSee('Available balance')
        ->assertSee('$75.25')
        ->assertSee('Add funds')
        ->assertDontSee('Wallet balance');
});

test('business wallet summary uses the authenticated seller balance', function () {
    $currency = Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);
    $seller = User::factory()->create();
    $seller->forceFill(['is_seller' => true, 'display_currency' => $currency->code])->save();
    $otherSeller = User::factory()->create();
    $otherSeller->forceFill(['is_seller' => true])->save();

    SellerBalance::query()->create([
        'user_id' => $seller->getKey(),
        'currency_code' => $currency->code,
        'available_amount' => '22.50000000',
        'pending_amount' => '3.25000000',
        'reserved_amount' => '0.00000000',
    ]);
    SellerBalance::query()->create([
        'user_id' => $otherSeller->getKey(),
        'currency_code' => $currency->code,
        'available_amount' => '999.99000000',
        'pending_amount' => '0.00000000',
        'reserved_amount' => '0.00000000',
    ]);

    Livewire::actingAs($seller)
        ->test('app-wallet-summary', ['workspace' => 'business'])
        ->assertSee('$22.50')
        ->assertSee('$3.25')
        ->assertDontSee('$999.99');
});

test('sidebar lists only unread conversations belonging to the authenticated user', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $otherSeller = User::factory()->create();

    $conversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'Private unread service update',
    ]);

    $otherConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $otherBuyer->getKey(),
        'seller_id' => $otherSeller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $otherConversation->getKey(),
        'sender_id' => $otherSeller->getKey(),
        'body' => 'Message belonging to another user',
    ]);

    Livewire::actingAs($buyer)
        ->test('app-sidebar')
        ->assertSee('Unread messages')
        ->assertSee('Private unread service update')
        ->assertDontSee('Message belonging to another user');
});

test('sidebar hides messages after the user read the conversation', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $conversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'This message has been read',
    ]);
    $conversation->markMessagesRead($buyer);

    Livewire::actingAs($buyer)
        ->test('app-sidebar')
        ->assertDontSee('This message has been read');
});

test('sidebar previews order messages without exposing internal notes', function () {
    $currency = Currency::query()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
        'decimal_places' => 2,
    ]);
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $order = Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => 'GL-TEST-1001',
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'currency_code' => $currency->code,
        'subtotal' => '25.00000000',
        'total' => '25.00000000',
        'idempotency_key' => (string) Str::uuid(),
    ]);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Seller->value,
        'body' => 'Your order update is ready',
    ]);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Staff->value,
        'body' => 'Private internal order note',
        'is_internal' => true,
    ]);

    Livewire::actingAs($buyer)
        ->test('app-sidebar')
        ->assertSee('Your order update is ready')
        ->assertDontSee('Private internal order note');
});

test('opening a notification marks it read and redirects to its safe route', function () {
    $user = User::factory()->create();
    $notification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\AccountTemporarilyLocked',
        'data' => [
            'title' => 'Security update',
            'body' => 'Review your account settings.',
            'route' => 'profile.edit',
        ],
    ]);

    Livewire::actingAs($user)
        ->test('app-notification-center')
        ->assertSee('Security update')
        ->call('openNotification', $notification->getKey())
        ->assertRedirect(route('profile.edit'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('a user cannot mark another users notification as read', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $notification = $otherUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\AccountTemporarilyLocked',
        'data' => ['title' => 'Private notification'],
    ]);

    Livewire::actingAs($user)
        ->test('app-notification-center')
        ->call('markAsRead', $notification->getKey())
        ->assertStatus(404);

    expect($notification->fresh()->read_at)->toBeNull();
});
