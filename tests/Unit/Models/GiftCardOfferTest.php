<?php

use App\Models\GiftCardOffer;
use Tests\TestCase;

uses(TestCase::class);

it('calculates remaining gift card offer amount', function () {
    $offer = new GiftCardOffer([
        'total_amount' => '500',
        'reserved_amount' => '100',
        'sold_amount' => '150',
    ]);

    expect($offer->availableAmount())->toBe('250');
});

it('does not expose negative remaining gift card offer amount', function () {
    $offer = new GiftCardOffer([
        'total_amount' => '100',
        'reserved_amount' => '80',
        'sold_amount' => '50',
    ]);

    expect($offer->availableAmount())->toBe('0');
});
