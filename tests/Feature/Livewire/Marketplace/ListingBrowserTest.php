<?php

use App\Livewire\Marketplace\ListingBrowser;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceDemoListingSeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps short search input while typing and filters marketplace listings', function (): void {
    $this->seed([
        CurrencySeeder::class,
        MarketplaceCategorySeeder::class,
        MarketplaceDemoListingSeeder::class,
    ]);

    Livewire::test(ListingBrowser::class)
        ->assertSeeHtml('wire:loading.class="opacity-60 pointer-events-none"')
        ->assertSeeHtml('wire:loading.attr="inert"')
        ->set('search', 'i')
        ->assertSet('search', 'i')
        ->set('search', 'instagram business')
        ->assertSet('search', 'instagram business')
        ->assertSeeText('Instagram business account with established audience')
        ->assertDontSeeText('Creator account with engaged audience');
});
