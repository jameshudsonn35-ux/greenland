<?php

use App\Enums\OrderMessageSenderType;
use App\Enums\OrderStatus;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Models\Currency;
use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\User;
use App\Notifications\MarketplaceOrderMessageReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

function createMessageTestOrder(User $buyer, User $seller, string $orderNumber = 'GL-MSG-1001'): Order
{
    $currency = Currency::query()->firstOrCreate(
        ['code' => 'USD'],
        ['name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2],
    );

    return Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => $orderNumber,
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'status' => OrderStatus::InProgress->value,
        'currency_code' => $currency->code,
        'subtotal' => '25.00000000',
        'total' => '25.00000000',
        'idempotency_key' => (string) Str::uuid(),
    ]);
}

test('messages page is authenticated and renders the conversation inbox', function () {
    $this->get(route('messages'))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('messages'))
        ->assertOk()
        ->assertSee('Messages')
        ->assertSee('Your messages');
});

test('messages are restricted to conversations involving the authenticated user', function () {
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
        'body' => 'A private update for this buyer',
    ]);

    $otherConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $otherBuyer->getKey(),
        'seller_id' => $otherSeller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $otherConversation->getKey(),
        'sender_id' => $otherSeller->getKey(),
        'body' => 'A message belonging to another user',
    ]);

    Livewire::actingAs($buyer)
        ->test(MessagesIndex::class)
        ->assertSee('A private update for this buyer')
        ->assertDontSee('A message belonging to another user');

    $this->actingAs($buyer)
        ->get(route('marketplace.conversations.show', ['conversation' => $otherConversation->public_id]))
        ->assertNotFound();
});

test('opening a conversation marks it read and sends a direct message', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $conversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);
    $incoming = MarketplaceMessage::query()->create([
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'Can I help with your order?',
    ]);

    Livewire::actingAs($buyer)
        ->test(MessagesIndex::class)
        ->call('setActive', 'c:'.$conversation->public_id)
        ->assertSee('Can I help with your order?')
        ->assertSet('selected', 'c:'.$conversation->public_id)
        ->set('body', 'Yes, please send an update.')
        ->call('send')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('marketplace_conversation_reads', [
        'conversation_id' => $conversation->getKey(),
        'user_id' => $buyer->getKey(),
        'last_read_message_id' => $incoming->getKey() + 1,
    ]);
    $this->assertDatabaseHas('marketplace_messages', [
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $buyer->getKey(),
        'body' => 'Yes, please send an update.',
    ]);
});

test('blocking a conversation prevents sending new messages', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $conversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);

    Livewire::actingAs($buyer)
        ->test(MessagesIndex::class)
        ->call('setActive', 'c:'.$conversation->public_id)
        ->call('toggleBlock')
        ->assertSee('Messaging is unavailable because this user is blocked.')
        ->set('body', 'This should not be sent.')
        ->call('send')
        ->assertHasErrors('body');

    $this->assertDatabaseHas('user_blocks', [
        'blocker_id' => $buyer->getKey(),
        'blocked_id' => $seller->getKey(),
    ]);
    $this->assertDatabaseMissing('marketplace_messages', [
        'conversation_id' => $conversation->getKey(),
        'body' => 'This should not be sent.',
    ]);
});

test('unread and archived filters track read state and conversation status', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $unreadConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $unreadConversation->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'Unread conversation preview',
    ]);

    $readConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $buyer->getKey(),
        'seller_id' => User::factory()->create()->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $readConversation->getKey(),
        'sender_id' => $readConversation->seller_id,
        'body' => 'Already read conversation preview',
    ]);
    $readConversation->markMessagesRead($buyer);

    Livewire::actingAs($buyer)
        ->test(MessagesIndex::class)
        ->set('filter', 'unread')
        ->assertSee('Unread conversation preview')
        ->assertDontSee('Already read conversation preview')
        ->call('setActive', 'c:'.$unreadConversation->public_id)
        ->call('back')
        ->set('filter', 'unread')
        ->assertDontSee('Unread conversation preview')
        ->call('setFilter', 'all')
        ->call('setActive', 'c:'.$unreadConversation->public_id)
        ->call('toggleArchive')
        ->set('filter', 'archived')
        ->assertSee('Unread conversation preview');

    $this->assertDatabaseHas('marketplace_conversations', [
        'id' => $unreadConversation->getKey(),
        'status' => 'archived',
    ]);
});

test('order inbox hides internal notes and sends participant messages with notifications', function () {
    Notification::fake();

    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $order = createMessageTestOrder($buyer, $seller);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Seller,
        'body' => 'Your order update is ready',
    ]);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Staff,
        'body' => 'A private internal order note',
        'is_internal' => true,
    ]);

    Livewire::actingAs($buyer)
        ->test(MessagesIndex::class)
        ->set('filter', 'unread')
        ->assertSee('Your order update is ready')
        ->assertDontSee('A private internal order note')
        ->set('filter', 'orders')
        ->assertSee('Your order update is ready')
        ->assertDontSee('A private internal order note')
        ->call('setActive', 'o:'.$order->uuid)
        ->assertSee('Your order update is ready')
        ->set('body', 'Thanks for the update.')
        ->call('send')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('order_messages', [
        'order_id' => $order->getKey(),
        'sender_id' => $buyer->getKey(),
        'body' => 'Thanks for the update.',
        'is_internal' => false,
    ]);
    Notification::assertSentTo($seller, MarketplaceOrderMessageReceived::class);
});
