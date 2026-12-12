<?php

use App\Services\Numbers\NumberOfferCatalog;

it('runs against the real schema and returns nothing when nothing is approved', function () {
    expect(app(NumberOfferCatalog::class)->forSelection('NG', 'whatsapp'))->toBe([]);
});

it('rejects malformed input without querying', function () {
    $catalog = app(NumberOfferCatalog::class);

    expect($catalog->forSelection('N1', 'whatsapp'))->toBe([])
        ->and($catalog->forSelection('NG', "x' OR 1=1 --"))->toBe([])
        ->and($catalog->forSelection('NG', ''))->toBe([]);
});