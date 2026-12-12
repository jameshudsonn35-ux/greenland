<?php

use App\Models\P2pAsset;
use App\Models\P2pAssetNetwork;
use App\Models\P2pNetwork;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\P2pCryptoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('seeds asset quantities at token precision', function (): void {
    Storage::fake('public');

    $this->seed([CurrencySeeder::class, P2pCryptoSeeder::class]);

    expect(P2pAsset::query()->where('symbol', 'USDT')->value('decimals'))->toBe(6)
        ->and(P2pAsset::query()->where('symbol', 'BTC')->value('decimals'))->toBe(8)
        ->and(P2pAsset::query()->where('symbol', 'ETH')->value('decimals'))->toBe(18);
});

it('uses crypto marks instead of ticker text in generated placeholder logos', function (): void {
    Storage::fake('public');
    $this->seed([CurrencySeeder::class, P2pCryptoSeeder::class]);

    Storage::disk('public')->put('p2p/assets/usdt.svg', '<!-- greenland-placeholder --><svg>USDT</svg>');
    $this->seed(P2pCryptoSeeder::class);

    $logo = Storage::disk('public')->get('p2p/assets/usdt.svg');

    expect($logo)->toContain('>₮</text>')
        ->and($logo)->not->toContain('>USDT</text>');
});

it('fills missing reference details without replacing admin catalog choices', function (): void {
    Storage::fake('public');
    $this->seed([CurrencySeeder::class, P2pCryptoSeeder::class]);

    $asset = P2pAsset::query()->where('symbol', 'USDT')->firstOrFail();
    $network = P2pNetwork::query()->where('code', 'TRC20')->firstOrFail();
    $pair = P2pAssetNetwork::query()
        ->where('p2p_asset_id', $asset->getKey())
        ->where('p2p_network_id', $network->getKey())
        ->firstOrFail();

    $asset->forceFill([
        'name' => 'Curated Tether',
        'decimals' => 4,
        'is_active' => false,
        'media_type' => 'glyph',
        'image' => null,
        'image_alt' => 'Curated logo description',
        'glyph' => '₮',
        'color' => '#123456',
    ])->save();
    $network->forceFill([
        'is_active' => false,
        'media_type' => 'none',
        'image' => null,
    ])->save();
    $pair->forceFill([
        'contract_address' => null,
        'min_amount' => '0',
        'min_confirmations' => 7,
        'fee_note' => null,
        'is_active' => false,
    ])->save();

    $this->seed(P2pCryptoSeeder::class);

    $asset->refresh();
    $network->refresh();
    $pair->refresh();

    expect($asset->name)->toBe('Curated Tether')
        ->and($asset->decimals)->toBe(4)
        ->and($asset->is_active)->toBeFalse()
        ->and($asset->media_type)->toBe('image')
        ->and($asset->image)->toBe('p2p/assets/usdt.svg')
        ->and($asset->image_alt)->toBe('Curated logo description')
        ->and($asset->glyph)->toBe('₮')
        ->and($asset->color)->toBe('#123456');

    expect($network->is_active)->toBeFalse()
        ->and($network->image)->toBe('p2p/networks/trx.svg');

    expect($pair->contract_address)->toBe('TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t')
        ->and((string) $pair->min_amount)->toBe('1.000000000000000000')
        ->and($pair->min_confirmations)->toBe(7)
        ->and($pair->fee_note)->toBe('The merchant pays the network fee.')
        ->and($pair->is_active)->toBeFalse();
});
