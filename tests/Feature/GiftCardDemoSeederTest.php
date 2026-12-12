<?php

use App\Enums\GiftCardOfferStatus;
use App\Models\GiftCardOffer;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\GiftCardDemoSeeder;
use Database\Seeders\Demo\MarketplaceUserSeeder;
use Database\Seeders\GiftCardBrandSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('reuses the marketplace account for gift-card offers and stays idempotent', function (): void {
    Storage::fake('public');
    $definitions = require database_path('seeders/data/gift-card-brands.php');

    foreach ($definitions as $definition) {
        Storage::disk('public')->put('gift-card-brands/'.$definition['image'], '<svg></svg>');
    }

    $this->seed([CurrencySeeder::class, GiftCardBrandSeeder::class, GiftCardDemoSeeder::class]);

    $seller = User::query()
        ->where('email', MarketplaceUserSeeder::ACCOUNT_EMAIL)
        ->firstOrFail();
    $appleOffer = GiftCardOffer::query()
        ->where('public_id', '01M8VNGDRRJSMJ6YT6TN8X792Q')
        ->firstOrFail();
    $appleOffer->forceFill(['status' => GiftCardOfferStatus::Paused])->save();

    $this->seed(GiftCardDemoSeeder::class);

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('gift_card_offers', 6);
    $this->assertDatabaseHas('gift_card_offers', [
        'id' => $appleOffer->getKey(),
        'user_id' => $seller->getKey(),
        'status' => GiftCardOfferStatus::Paused->value,
    ]);

    expect(GiftCardOffer::query()->distinct()->pluck('user_id')->all())
        ->toBe([$seller->getKey()]);

    $this->withoutVite();
    $this->get(route('giftcards.marketplace'))
        ->assertOk()
        ->assertSee('Steam')
        ->assertSee('Google Play');
});
