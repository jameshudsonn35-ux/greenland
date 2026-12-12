<?php

use App\Exceptions\NumberPurchaseException;
use App\Models\User;
use App\Services\Numbers\NumberPricing;
use App\Services\Numbers\NumberPurchaseService;

it('refuses to sell while the master switches are off', function () {
    expect(fn () => app(NumberPurchaseService::class)->purchase(
        User::factory()->create(), 1, 'abcdefabcdefabcdef', '0.15', null, 'NG', 'whatsapp',
    ))->toThrow(NumberPurchaseException::class);
});

it('rounds the charge to the currency and rejects unusable prices', function () {
    $pricing = app(NumberPricing::class);

    expect($pricing->charge('0.085', 'USD'))->toBe('0.09')
        ->and($pricing->charge('0.001', 'USD'))->toBeNull()
        ->and($pricing->charge('abc', 'USD'))->toBeNull()
        ->and($pricing->charge('-1', 'USD'))->toBeNull();
});