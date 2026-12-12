<?php

use App\Livewire\Marketplace\FavoriteToggle;
use App\Livewire\Marketplace\SavedListings;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows only the signed-in user’s saved and currently available listings', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $savedListing = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $otherUserListing = Product::query()->where('slug', 'creator-account-engaged-audience')->firstOrFail();
    $unavailableListing = Product::query()->where('slug', 'editorial-lightroom-preset-collection')->firstOrFail();
    $unavailableListing->forceFill(['status' => 'paused'])->save();

    $user = User::factory()->create();
    $user->favoriteProducts()->attach([$savedListing->id, $unavailableListing->id]);
    User::factory()->create()->favoriteProducts()->attach($otherUserListing->id);
    $this->actingAs($user);

    Livewire::test(SavedListings::class)
        ->assertSee($savedListing->title)
        ->assertDontSee($otherUserListing->title)
        ->assertDontSee($unavailableListing->title)
        ->assertSee('Remove from favorites');
});

it('removes a listing from the page when its favorite is toggled off', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $listing = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $user = User::factory()->create();
    $user->favoriteProducts()->attach($listing->id);
    $this->actingAs($user);
    $page = Livewire::test(SavedListings::class)->assertSee($listing->title);

    Livewire::test(FavoriteToggle::class, ['productId' => $listing->id])
        ->call('toggle')
        ->assertDispatched(FavoriteToggle::FAVORITES_UPDATED_EVENT);

    $page->dispatch(FavoriteToggle::FAVORITES_UPDATED_EVENT)
        ->assertDontSee($listing->title)
        ->assertSee('No saved listings yet');
});

it('shows a browse action when the account has no saved listings', function (): void {
    $this->actingAs(User::factory()->create());

    Livewire::test(SavedListings::class)
        ->assertSee('No saved listings yet')
        ->assertSee('Explore marketplace');
});

it('requires authentication to open the saved listings route', function (): void {
    $this->get(route('saved'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('saved'))
        ->assertOk()
        ->assertSee('Saved services');
});
