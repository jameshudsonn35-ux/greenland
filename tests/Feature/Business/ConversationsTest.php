<?php

use App\Enums\OrderMessageSenderType;
use App\Enums\OrderStatus;
use App\Livewire\Business\Conversations as BusinessConversations;
use App\Models\Currency;
use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use App\Notifications\MarketplaceOrderMessageReceived;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

function createBusinessConversationsSeller(): User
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
        'store_name' => 'Customer Messages Store',
        'slug' => 'customer-messages-'.$seller->getKey(),
    ]);

    return $seller;
}

function createBusinessConversationsOrder(User $seller, User $buyer): Order
{
    $currency = Currency::query()->firstOrCreate(
        ['code' => 'USD'],
        ['name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2],
    );

    return Order::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'order_number' => 'GL-BIZ-MSG-'.Str::upper(Str::random(8)),
        'buyer_id' => $buyer->getKey(),
        'seller_id' => $seller->getKey(),
        'status' => OrderStatus::InProgress->value,
        'payment_state' => 'paid',
        'fulfillment_state' => 'in_progress',
        'currency_code' => $currency->code,
        'subtotal' => '25.00000000',
        'total' => '25.00000000',
        'seller_gross' => '25.00000000',
        'seller_fee' => '2.50000000',
        'seller_net' => '22.50000000',
        'idempotency_key' => (string) Str::uuid(),
        'metadata' => ['source' => 'marketplace'],
    ]);
}

it('shows only seller-side customer conversations in the business inbox', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessConversationsSeller();
    $customer = User::factory()->create();
    $otherSeller = User::factory()->create();
    $otherCustomer = User::factory()->create();

    $customerConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $customer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $customerConversation->getKey(),
        'sender_id' => $customer->getKey(),
        'body' => 'A customer asked about my store.',
    ]);

    $personalConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $seller->getKey(),
        'seller_id' => $otherSeller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $personalConversation->getKey(),
        'sender_id' => $otherSeller->getKey(),
        'body' => 'A message from my own seller conversation.',
    ]);

    $unrelatedConversation = MarketplaceConversation::query()->create([
        'buyer_id' => $otherCustomer->getKey(),
        'seller_id' => $otherSeller->getKey(),
    ]);
    MarketplaceMessage::query()->create([
        'conversation_id' => $unrelatedConversation->getKey(),
        'sender_id' => $otherCustomer->getKey(),
        'body' => 'A message for another seller.',
    ]);
    $personalOrder = createBusinessConversationsOrder($otherSeller, $seller);

    $this->get(route('seller.conversations.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($seller)
        ->get(route('seller.conversations.index'))
        ->assertOk()
        ->assertSeeText('Customer messages');

    Livewire::actingAs($seller)
        ->test(BusinessConversations::class)
        ->assertSeeText('Customer messages')
        ->assertSeeText('A customer asked about my store.')
        ->assertSee('wire:click="setActive(\'c:'.$customerConversation->public_id.'\')"', false)
        ->assertDontSee('wire:click="setActive(\'c:'.$personalConversation->public_id.'\')"', false)
        ->assertDontSee('wire:click="setActive(\'c:'.$unrelatedConversation->public_id.'\')"', false)
        ->assertDontSee('wire:click="setActive(\'o:'.$personalOrder->uuid.'\')"', false);

    Livewire::actingAs($seller)
        ->test(BusinessConversations::class)
        ->call('setActive', 'c:'.$personalConversation->public_id)
        ->assertNotFound();

    Livewire::actingAs($seller)
        ->test(BusinessConversations::class)
        ->call('setActive', 'o:'.$personalOrder->uuid)
        ->assertNotFound();
});

it('lets a business seller reply to a customer conversation', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessConversationsSeller();
    $customer = User::factory()->create();
    $conversation = MarketplaceConversation::query()->create([
        'buyer_id' => $customer->getKey(),
        'seller_id' => $seller->getKey(),
    ]);

    Livewire::actingAs($seller)
        ->test(BusinessConversations::class)
        ->call('setActive', 'c:'.$conversation->public_id)
        ->set('body', 'Thanks for contacting my store.')
        ->call('send')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('marketplace_messages', [
        'conversation_id' => $conversation->getKey(),
        'sender_id' => $seller->getKey(),
        'body' => 'Thanks for contacting my store.',
    ]);
});

it('lets a business seller reply to customer order messages', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessConversationsSeller();
    $customer = User::factory()->create();
    $order = createBusinessConversationsOrder($seller, $customer);
    OrderMessage::query()->create([
        'order_id' => $order->getKey(),
        'sender_id' => $customer->getKey(),
        'sender_type' => OrderMessageSenderType::Buyer,
        'body' => 'Could you share an update on my order?',
    ]);
    Notification::fake();

    Livewire::actingAs($seller)
        ->test(BusinessConversations::class)
        ->call('setActive', 'o:'.$order->uuid)
        ->assertSee('Could you share an update on my order?')
        ->set('body', 'Your order is progressing as planned.')
        ->call('send')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('order_messages', [
        'order_id' => $order->getKey(),
        'sender_id' => $seller->getKey(),
        'sender_type' => OrderMessageSenderType::Seller->value,
        'body' => 'Your order is progressing as planned.',
        'is_internal' => false,
    ]);
    Notification::assertSentTo($customer, MarketplaceOrderMessageReceived::class);
});
