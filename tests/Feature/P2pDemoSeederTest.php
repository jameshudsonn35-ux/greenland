<?php

use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\MarketplaceUserSeeder;
use Database\Seeders\P2pCryptoSeeder;
use Database\Seeders\P2pDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('reuses the marketplace demo account for all p2p offers and stays idempotent', function (): void {
    Storage::fake('public');

    $this->seed([CurrencySeeder::class, P2pCryptoSeeder::class, P2pDemoSeeder::class]);

    $seller = User::query()
        ->where('email', MarketplaceUserSeeder::ACCOUNT_EMAIL)
        ->firstOrFail();

    $this->seed(P2pDemoSeeder::class);

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('p2p_merchants', 1);
    $this->assertDatabaseCount('p2p_ads', 4);
    $this->assertDatabaseHas('p2p_merchants', [
        'user_id' => $seller->getKey(),
        'display_name' => 'Kelechi O. (demo)',
    ]);

    expect($seller->name)->toBe(MarketplaceUserSeeder::ACCOUNT_NAME)
        ->and(DB::table('p2p_ads')->distinct()->pluck('user_id')->all())
        ->toBe([$seller->getKey()]);
});
