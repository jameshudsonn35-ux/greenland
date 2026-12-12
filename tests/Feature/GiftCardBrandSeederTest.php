<?php

use App\Models\GiftCardBrand;
use Database\Seeders\GiftCardBrandSeeder;
use Illuminate\Support\Facades\Storage;

it('seeds the image-backed gift-card brand catalog idempotently without overwriting admin choices', function (): void {
    Storage::fake('public');
    $definitions = require database_path('seeders/data/gift-card-brands.php');

    foreach ($definitions as $definition) {
        Storage::disk('public')->put('gift-card-brands/'.$definition['image'], '<svg></svg>');
    }

    $this->seed(GiftCardBrandSeeder::class);
    $brand = GiftCardBrand::query()->where('code', 'APPLE')->firstOrFail();
    $brand->forceFill([
        'is_active' => false,
        'sort_order' => 3,
        'icon' => 'heroicon-o-gift',
    ])->save();

    $this->seed(GiftCardBrandSeeder::class);

    expect(GiftCardBrand::query()->count())->toBe(count($definitions));
    expect($brand->fresh()->image)->toBe('gift-card-brands/apple.svg');
    expect($brand->fresh()->is_active)->toBeFalse();
    expect($brand->fresh()->sort_order)->toBe(3);
    expect($brand->fresh()->icon)->toBe('heroicon-o-gift');
});

it('does not partially seed the catalog when a configured image is missing', function (): void {
    Storage::fake('public');

    expect(fn () => app(GiftCardBrandSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'is missing from the public disk');

    $this->assertDatabaseCount('gift_card_brands', 0);
});
