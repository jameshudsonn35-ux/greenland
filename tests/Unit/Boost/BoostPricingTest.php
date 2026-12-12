<?php

use App\Services\Boost\BoostPricing;

it('prices per unit from the cost per 1,000 plus margin, rounding up', function () {
    expect(BoostPricing::unitPrice('0.90', 1000, '25'))->toBe('0.00112500')
        ->and(BoostPricing::unitPrice('1.00', 1000, '0'))->toBe('0.00100000')
        ->and(BoostPricing::unitPrice('0.333333', 1000, '0'))->toBe('0.00000034');
});

it('rejects a cost unit that is not a power of ten', function () {
    expect(fn () => BoostPricing::unitPrice('1', 500, '0'))->toThrow(InvalidArgumentException::class);
});

it('detects a price below the provider cost', function () {
    expect(BoostPricing::belowCost('0.0008', '0.90', 1000))->toBeTrue()
        ->and(BoostPricing::belowCost('0.001', '0.90', 1000))->toBeFalse();
});

it('charges in proportion to delivery, rounding the charge down and the refund up', function () {
    expect(BoostPricing::split('1.13', 750, 1000, 2))->toBe(['charge' => '0.84', 'refund' => '0.29'])
        ->and(BoostPricing::split('1.13', 0, 1000, 2))->toBe(['charge' => '0.00', 'refund' => '1.13'])
        ->and(BoostPricing::split('1.13', 1000, 1000, 2))->toBe(['charge' => '1.13', 'refund' => '0.00'])
        ->and(BoostPricing::split('500', 1, 3, 0))->toBe(['charge' => '166', 'refund' => '334']);
});

it('refuses impossible delivery figures', function () {
    expect(fn () => BoostPricing::split('1.13', 1001, 1000, 2))->toThrow(InvalidArgumentException::class)
        ->and(fn () => BoostPricing::split('1.13', -1, 1000, 2))->toThrow(InvalidArgumentException::class);
});