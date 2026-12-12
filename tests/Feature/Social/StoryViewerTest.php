<?php

use App\Enums\StoryStatus;
use App\Livewire\Social\StoryViewer;
use App\Models\SellerProfile;
use App\Models\Story;
use App\Models\User;
use Livewire\Livewire;

test('buyers can view active seller stories and open the seller store without replying', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create(['name' => 'North Shop Owner']);
    $seller->is_seller = true;
    $seller->save();

    $profile = SellerProfile::query()->create([
        'user_id' => $seller->getKey(),
        'store_name' => 'North Shop',
        'slug' => 'north-shop',
    ]);
    $profile->status = 'active';
    $profile->save();

    $story = Story::query()->create([
        'user_id' => $seller->getKey(),
        'caption' => 'Fresh arrivals are here.',
        'status' => StoryStatus::Active,
        'published_at' => now()->subMinute(),
        'expires_at' => now()->addHour(),
    ]);
    $nextStory = Story::query()->create([
        'user_id' => $seller->getKey(),
        'caption' => 'The next update is here.',
        'status' => StoryStatus::Active,
        'published_at' => now(),
        'expires_at' => now()->addHour(),
    ]);

    $this->actingAs($buyer);

    Livewire::test(StoryViewer::class)
        ->call('openStory', (int) $story->getKey())
        ->assertSee('North Shop')
        ->assertSee('Fresh arrivals are here.')
        ->assertSee('Next story')
        ->call('nextStory')
        ->assertSee('The next update is here.')
        ->assertSee('Previous story')
        ->call('previousStory')
        ->assertSee('Fresh arrivals are here.')
        ->call('openStory', (int) $story->getKey())
        ->assertSee('View store')
        ->assertSee('/store/north-shop')
        ->assertDontSee('Reply')
        ->assertDontSee('Send');

    $this->assertDatabaseHas('story_views', [
        'story_id' => $story->getKey(),
        'user_id' => $buyer->getKey(),
    ]);
    $this->assertDatabaseCount('story_views', 2);
    expect($story->fresh()->views_count)->toBe(1);
    expect($nextStory->fresh()->views_count)->toBe(1);
});

test('expired seller stories are not displayed', function () {
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    $seller->is_seller = true;
    $seller->save();

    $profile = SellerProfile::query()->create([
        'user_id' => $seller->getKey(),
        'store_name' => 'Expired Shop',
        'slug' => 'expired-shop',
    ]);
    $profile->status = 'active';
    $profile->save();

    Story::query()->create([
        'user_id' => $seller->getKey(),
        'status' => StoryStatus::Active,
        'published_at' => now()->subHours(25),
        'expires_at' => now()->subHour(),
    ]);

    $this->actingAs($buyer);

    Livewire::test(StoryViewer::class)->assertDontSee('Expired Shop');
});

test('the seller stories section is hidden when there are no live stories', function () {
    $buyer = User::factory()->create();
    $this->actingAs($buyer);

    Livewire::test(StoryViewer::class)
        ->assertDontSee('Seller stories')
        ->assertDontSee('No seller stories yet');
});
