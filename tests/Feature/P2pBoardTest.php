<?php

use App\Models\P2pAsset;
use App\Models\Setting;
use App\Models\User;
use App\Support\P2p\P2pStateMap;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\P2pCryptoSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('shows the P2P offers board publicly when enabled', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'p2p.enabled')->firstOrFail()->update(['value' => '1']);
    Setting::query()->where('key', 'site.name')->firstOrFail()->update(['value' => 'Test Exchange']);
    config([
        'p2p.market.transfer_notice.title' => 'Review before confirming',
        'p2p.market.transfer_notice.message' => 'A configurable notice for :site_name.',
    ]);
    $this->withoutVite();

    $this->get(route('p2p.market'))
        ->assertOk()
        ->assertSee('id="p2p-offers"', false)
        ->assertSee('No offers right now')
        ->assertSee('Review before confirming')
        ->assertSee('A configurable notice for Test Exchange.')
        ->assertSee('Safety tips')
        ->assertSee('role="dialog"', false)
        ->assertSee('Only confirm receipt after the crypto is visible in your wallet')
        ->assertDontSee('id="app-sidebar"', false);
});

it('serves local crypto icons from the current request host', function (): void {
    config([
        'app.url' => 'https://configured.example',
        'filesystems.disks.public.url' => 'https://configured.example/storage',
    ]);
    Storage::fake('public');
    $this->seed([SettingSeeder::class, CurrencySeeder::class, P2pCryptoSeeder::class]);
    Setting::query()->where('key', 'p2p.enabled')->firstOrFail()->update(['value' => '1']);
    $this->withoutVite();

    $this->get('https://market.example/p2p')
        ->assertOk()
        ->assertSee('src="https://market.example/storage/p2p/assets/usdt.svg"', false)
        ->assertDontSee('src="https://configured.example/storage/p2p/assets/usdt.svg"', false);
});

it('shows the seller profile avatar on P2P offers', function (): void {
    Storage::fake('public');
    $this->seed([SettingSeeder::class, CurrencySeeder::class, P2pCryptoSeeder::class]);
    Setting::query()->where('key', 'p2p.enabled')->firstOrFail()->update(['value' => '1']);
    Setting::flush();
    $seller = User::factory()->create();
    $seller->forceFill(['avatar' => 'https://example.test/p2p-seller.png'])->save();
    $assetId = DB::table('p2p_assets')->where('symbol', 'USDT')->value('id');
    $networkId = DB::table('p2p_networks')->where('code', 'TRC20')->value('id');
    $pairId = DB::table('p2p_asset_networks')
        ->where('p2p_asset_id', $assetId)
        ->where('p2p_network_id', $networkId)
        ->value('id');
    $now = now();

    DB::table('p2p_merchants')->insert([
        'user_id' => $seller->getKey(),
        'status' => P2pStateMap::MERCHANT_APPROVED,
        'display_name' => 'Test P2P Seller',
        'terms_accepted_at' => $now,
        'completed_count' => 100,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('p2p_ads')->insert([
        'reference' => 'P2P-AVATAR-TEST',
        'user_id' => $seller->getKey(),
        'side' => P2pStateMap::SIDE_SELL,
        'p2p_asset_id' => $assetId,
        'p2p_network_id' => $networkId,
        'p2p_asset_network_id' => $pairId,
        'fiat_currency' => 'NGN',
        'price_type' => P2pStateMap::PRICE_FIXED,
        'price' => '1500',
        'total_qty' => '500',
        'min_fiat_amount' => '10000',
        'max_fiat_amount' => '100000',
        'status' => P2pStateMap::AD_ACTIVE,
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $this->withoutVite();

    $this->get(route('p2p.market'))
        ->assertOk()
        ->assertSee('src="https://example.test/p2p-seller.png"', false)
        ->assertSee('alt="Test P2P Seller"', false)
        ->assertDontSee($seller->email);
});

it('shows the P2P offers board in the app layout for authenticated users', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'p2p.enabled')->firstOrFail()->update(['value' => '1']);
    $this->withoutVite();
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->get(route('p2p.market'))
        ->assertOk()
        ->assertSee('id="app-sidebar"', false)
        ->assertSee('id="p2p-offers"', false)
        ->assertSee('No offers right now');
});

it('keeps the P2P offers board unavailable while disabled', function (): void {
    $this->seed(SettingSeeder::class);
    $this->withoutVite();

    $this->get(route('p2p.market'))->assertNotFound();
});

it('selects an active asset when the configured or requested default is inactive', function (): void {
    $this->seed([SettingSeeder::class, P2pCryptoSeeder::class]);
    Setting::query()->where('key', 'p2p.enabled')->firstOrFail()->update(['value' => '1']);
    Setting::query()->where('key', 'p2p.default_asset')->firstOrFail()->update(['value' => 'USDT']);
    P2pAsset::query()->whereIn('symbol', ['USDT', 'USDC'])->update(['is_active' => false]);
    $this->withoutVite();

    $this->get(route('p2p.market', ['asset' => 'USDT']))
        ->assertOk()
        ->assertSee('BTC')
        ->assertSee('Bitcoin')
        ->assertDontSee('USDT Tether');
});

it('uses the configured P2P help copy and current site name', function (): void {
    $this->seed(SettingSeeder::class);
    Setting::query()->where('key', 'site.name')->firstOrFail()->update(['value' => 'Test Exchange']);
    config([
        'p2p.help.hero_description' => 'Trade on :site_name with the steps below.',
        'p2p.steps.1.1' => 'Your fiat is held in your :site_name wallet while the order is open.',
        'p2p.help.safety_disclaimer' => ':site_name does not verify blockchain transfers.',
    ]);
    $this->withoutVite();

    $this->get(route('p2p.help'))
        ->assertOk()
        ->assertSee('How P2P trading works')
        ->assertSee('Test Exchange P2P')
        ->assertSee('Trade on Test Exchange with the steps below.')
        ->assertSee('Your fiat is held in your Test Exchange wallet while the order is open.')
        ->assertSee('Test Exchange does not verify blockchain transfers.')
        ->assertSee('Trade safely')
        ->assertSee('aria-controls="p2p-help-safety-modal"', false)
        ->assertSee('id="p2p-help-safety-modal"', false)
        ->assertDontSee('id="app-sidebar"', false);
});
