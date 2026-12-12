<?php

use App\Livewire\Marketplace\FavoriteToggle;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('saves and removes a listing from an authenticated user favorites', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test(FavoriteToggle::class, ['productId' => $product->id])
        ->call('toggle')
        ->assertSet('isFavorited', true);

    $this->assertDatabaseHas('product_favorites', [
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);

    $component->call('toggle')->assertSet('isFavorited', false);

    $this->assertDatabaseMissing('product_favorites', [
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);
});

it('renders one heart icon for the favorite control', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(FavoriteToggle::class, ['productId' => $product->id]);

    expect(substr_count($component->html(), '<svg'))->toBe(1);
});

it('renders a saved favorite heart in red', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(FavoriteToggle::class, [
        'productId' => $product->id,
        'isFavorited' => true,
    ]);

    expect($component->html())
        ->toContain('text-danger')
        ->not->toContain('text-muted');
});

it('forbids guests from saving a listing', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();

    Livewire::test(FavoriteToggle::class, ['productId' => $product->id])
        ->call('toggle')
        ->assertForbidden();

    $this->assertDatabaseMissing('product_favorites', [
        'product_id' => $product->id,
    ]);
});

it('does not save a listing that is no longer available', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    $product = Product::query()->where('slug', 'instagram-business-account-established-audience')->firstOrFail();
    $product->forceFill(['status' => 'paused'])->save();
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(FavoriteToggle::class, ['productId' => $product->id])
        ->call('toggle')
        ->assertNotFound();

    $this->assertDatabaseMissing('product_favorites', [
        'user_id' => $user->id,
        'product_id' => $product->id,
    ]);
});

