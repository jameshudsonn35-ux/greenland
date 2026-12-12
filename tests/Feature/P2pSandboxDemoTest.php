<?php

use App\Models\Setting;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\P2pCryptoSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('does not render the retired sandbox controls on the public P2P board', function (): void {
    Storage::fake('public');

    $this->seed([
        CurrencySeeder::class,
        SettingSeeder::class,
        P2pCryptoSeeder::class,
    ]);

    Setting::query()->where('key', 'p2p.enabled')->update(['value' => '1']);
    Setting::flush();
    $this->withoutVite();

    $this->get(route('p2p.market'))
        ->assertOk()
        ->assertDontSee('Try sandbox demo')
        ->assertDontSee('Sandbox demo only')
        ->assertDontSee('Simulate crypto release');
});
