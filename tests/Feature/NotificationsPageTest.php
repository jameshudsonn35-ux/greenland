<?php

use App\Models\User;
use App\Enums\NotificationCategory;
use App\Notifications\GiftCardOrderNotification;
use App\Notifications\P2pOrderNotification;
use App\Services\Notifications\NotificationPresenter;
use Illuminate\Support\Str;

test('authenticated users can see their notifications on the notifications page', function () {
    $user = User::factory()->create();
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\AccountTemporarilyLocked',
        'data' => [
            'title' => 'Security update',
            'body' => 'Review your account settings.',
        ],
    ]);

    $response = $this->actingAs($user)->get(route('notifications'));

    $response->assertOk()
        ->assertSee('Everything about your account, in one place.')
        ->assertSee('Security update')
        ->assertSee('Review your account settings.');
});

test('gift-card notifications use the orders category and resolve their order route', function () {
    $user = User::factory()->create();
    $user->notify(new GiftCardOrderNotification(
        orderUuid: 'gift-card-order-uuid',
        title: 'New gift-card order',
        body: 'Review the order.',
    ));

    $notification = $user->notifications()->firstOrFail();
    $item = app(NotificationPresenter::class)->present($notification);

    expect($item->category)->toBe(NotificationCategory::Orders)
        ->and($item->url)->toBe(route('giftcards.order.show', ['uuid' => 'gift-card-order-uuid'], absolute: false))
        ->and($notification->data['category'])->toBe('order');
});

test('p2p notifications use the orders category and resolve their order route', function () {
    $user = User::factory()->create();
    $user->notify(new P2pOrderNotification(
        reference: 'P2P-TEST-01',
        title: 'New P2P order',
        body: 'Review the transfer details.',
    ));

    $notification = $user->notifications()->firstOrFail();
    $item = app(NotificationPresenter::class)->present($notification);

    expect($item->category)->toBe(NotificationCategory::Orders)
        ->and($item->url)->toBe(route('p2p.order', ['reference' => 'P2P-TEST-01'], absolute: false))
        ->and($notification->data['category'])->toBe('order');
});
