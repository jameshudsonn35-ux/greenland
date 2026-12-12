<?php

use App\Support\Marketplace\MoneyMath;

it('rounds half up when the fractional decimal is at least one half', function (): void {
    expect((string) MoneyMath::round('12.345', 2))->toBe('12.35');
});

it('does not increment when rounding down', function (): void {
    expect((string) MoneyMath::round('12.349', 2, 'down'))->toBe('12.34');
});

it('increments non-zero fractions when rounding up', function (): void {
    expect((string) MoneyMath::round('12.341', 2, 'up'))->toBe('12.35')
        ->and((string) MoneyMath::round('12.34', 2, 'up'))->toBe('12.34');
});

it('rounds percentages using exact decimal division', function (): void {
    expect((string) MoneyMath::percent('12.35', '10', 2))->toBe('1.24');
});

it('formats rounded values with grouped integers and the requested decimal places', function (): void {
    expect(MoneyMath::format('1234.5', 2))->toBe('1,234.50')
        ->and(MoneyMath::format('1234', 0))->toBe('1,234');
});

it('formats gift-card amounts stored with eighteen fractional places', function (): void {
    expect(MoneyMath::format('100.000000000000000000', 2))->toBe('100.00');
});
