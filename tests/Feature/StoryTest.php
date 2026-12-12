<?php

use App\Models\SellerProfile;
use App\Models\Story;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

it('creates a live story with a public identifier and 24-hour expiry', function () {
    $user = User::factory()->create();
    travelTo('2026-11-29 05:00:00');

    Story::create([
        'user_id' => $user->id,
        'caption' => 'New stock available',
    ]);

    $story = Story::where('user_id', $user->id)->firstOrFail();

    expect($story->public_id)->not->toBeNull()
        ->and(strlen((string) $story->public_id))->toBe(26)
        ->and($story->expires_at->diffInHours($story->published_at))->toBe(24)
        ->and(Story::live()->whereKey($story->id)->exists())->toBeTrue();
});

it('returns only stories that are active and not expired', function () {
    $user = User::factory()->create();
    $live = Story::create([
        'user_id' => $user->id,
        'published_at' => now(),
        'expires_at' => now()->addHour(),
    ]);
    $expired = Story::create([
        'user_id' => $user->id,
        'published_at' => now()->subHours(25),
        'expires_at' => now()->subHour(),
    ]);

    expect(Story::live()->pluck('id')->all())->toBe([$live->id])
        ->and(Story::live()->whereKey($expired->id)->exists())->toBeFalse();
});

it('falls back to Greenland colors for unsafe story backgrounds', function () {
    $story = new Story([
        'background' => 'url(https://example.com/image.png)',
    ]);

    expect($story->safe_background)->toBe('linear-gradient(135deg,#16a34a,#065f09)');
});

it('allows a buyer to follow a seller profile once', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create(['is_seller' => true]);
    $profile = SellerProfile::create([
        'user_id' => $seller->id,
        'store_name' => 'Greenland Store',
        'slug' => 'greenland-store',
    ]);

    $buyer->followedSellerProfiles()->attach($profile->id);

    expect($buyer->fresh()->followedSellerProfiles->pluck('id')->all())->toBe([$profile->id])
        ->and($profile->fresh()->followers->pluck('id')->all())->toBe([$buyer->id])
        ->and($buyer->sellerFollows()->count())->toBe(1);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
