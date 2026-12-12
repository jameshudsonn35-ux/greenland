<?php

use App\Livewire\Business\Stories as BusinessStories;
use App\Models\SellerEntitlement;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\Story;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function createBusinessStoriesSeller(int $monthlyStoryLimit = 5, bool $unlimited = false): User
{
    $seller = User::factory()->create();
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();
    $subscription = SellerPlanSubscription::query()->create([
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

    $profile = $seller->sellerProfile()->create([
        'store_name' => 'Story Desk Store',
        'slug' => 'story-desk-'.$seller->getKey(),
    ]);
    $profile->forceFill(['status' => 'active'])->save();

    SellerEntitlement::query()->create([
        'user_id' => $seller->getKey(),
        'seller_plan_subscription_id' => $subscription->getKey(),
        'feature_key' => 'stories_per_month',
        'limit_value' => $monthlyStoryLimit,
        'is_unlimited' => $unlimited,
        'expires_at' => now()->addMonth(),
    ]);

    return $seller;
}

it('shows only this seller’s stories and monthly promotion allowance', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessStoriesSeller(5);
    $otherSeller = createBusinessStoriesSeller(5);
    $story = Story::query()->create([
        'user_id' => $seller->getKey(),
        'caption' => 'This month’s new arrivals.',
        'views_count' => 12,
    ]);
    Story::query()->create([
        'user_id' => $otherSeller->getKey(),
        'caption' => 'Another seller’s private draft.',
    ]);

    $this->actingAs($seller)
        ->get(route('seller.stories.index'))
        ->assertOk()
        ->assertSeeText('Stories and promotions')
        ->assertSeeText('This month’s new arrivals.')
        ->assertSeeText('Monthly allowance')
        ->assertDontSeeText('Another seller’s private draft.');
});

it('publishes a seller story with an uploaded image and 24-hour expiry', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);
    Storage::fake('public');

    $seller = createBusinessStoriesSeller();
    $this->actingAs($seller);

    Livewire::test(BusinessStories::class)
        ->call('openCreate')
        ->set('caption', 'A limited-time store promotion.')
        ->set('image', UploadedFile::fake()->image('promotion.jpg'))
        ->call('publishStory')
        ->assertHasNoErrors()
        ->assertSet('showCreateForm', false);

    $story = Story::query()->where('user_id', $seller->getKey())->firstOrFail();

    expect($story->caption)->toBe('A limited-time store promotion.')
        ->and((int) $story->published_at->diffInHours($story->expires_at))->toBe(24)
        ->and($story->image_path)->not->toBeNull();

    Storage::disk('public')->assertExists($story->image_path);
});

it('requires story content and enforces the monthly plan allowance', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);
    $seller = createBusinessStoriesSeller(1);
    Story::query()->create([
        'user_id' => $seller->getKey(),
        'caption' => 'The monthly story allowance is already used.',
    ]);

    Livewire::actingAs($seller)
        ->test(BusinessStories::class)
        ->call('openCreate')
        ->call('publishStory')
        ->assertHasErrors(['caption' => 'required_without'])
        ->set('caption', 'A second promotion this month.')
        ->call('publishStory')
        ->assertHasErrors('story')
        ->assertSeeText('Your monthly story allowance has been reached');

    $this->assertDatabaseCount('stories', 1);
});

it('does not publish stories for storefronts that are not active', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);
    $seller = createBusinessStoriesSeller();
    $seller->sellerProfile()->firstOrFail()->forceFill(['status' => 'draft'])->save();

    Livewire::actingAs($seller)
        ->test(BusinessStories::class)
        ->call('openCreate')
        ->set('caption', 'A promotion before the store is live.')
        ->call('publishStory')
        ->assertHasErrors('story')
        ->assertSeeText('Publish your storefront before sharing stories with customers.');

    $this->assertDatabaseCount('stories', 0);
});

it('allows sellers to remove only their own stories', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);
    Storage::fake('public');

    $seller = createBusinessStoriesSeller();
    $otherSeller = createBusinessStoriesSeller();
    $ownStory = Story::query()->create([
        'user_id' => $seller->getKey(),
        'caption' => 'My live story.',
        'image_path' => 'stories/'.$seller->getKey().'/own.jpg',
    ]);
    $otherStory = Story::query()->create([
        'user_id' => $otherSeller->getKey(),
        'caption' => 'Another seller’s story.',
    ]);
    Storage::disk('public')->put($ownStory->image_path, 'story image');

    Livewire::actingAs($seller)
        ->test(BusinessStories::class)
        ->call('removeStory', (int) $otherStory->getKey())
        ->assertNotFound();

    Livewire::actingAs($seller)
        ->test(BusinessStories::class)
        ->call('removeStory', (int) $ownStory->getKey())
        ->assertHasNoErrors();

    expect($ownStory->fresh()->status->value)->toBe('removed');
    Storage::disk('public')->assertMissing($ownStory->image_path);
    $this->assertModelExists($otherStory->fresh());
});
