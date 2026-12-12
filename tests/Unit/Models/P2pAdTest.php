<?php

use App\Models\P2pAd;
use App\Models\P2pAssetNetwork;
use Tests\TestCase;

uses(TestCase::class);

it('returns remaining P2P advertisement quantity', function () {
    $ad = new P2pAd([
        'total_qty' => '100',
        'reserved_qty' => '15',
        'sold_qty' => '20',
    ]);

    expect($ad->availableQty())->toBe('65');
});

it('does not return negative P2P advertisement quantity', function () {
    $ad = new P2pAd([
        'total_qty' => '10',
        'reserved_qty' => '8',
        'sold_qty' => '5',
    ]);

    expect($ad->availableQty())->toBe('0');
});

it('stores P2P asset-network configuration through its model', function () {
    $link = new P2pAssetNetwork([
        'contract_address' => '0xabc',
        'min_confirmations' => 12,
        'min_amount' => '0.001',
        'is_active' => true,
    ]);

    expect($link->contract_address)->toBe('0xabc')
        ->and($link->min_confirmations)->toBe(12)
        ->and($link->is_active)->toBeTrue();
});
