<?php

use App\Enums\NumberPurchaseOutcome;
use App\Services\Providers\Numbers\Data\NumberPurchaseResult;

it('keeps ambiguous provider outcomes distinct from definitive failures', function (): void {
    $ambiguous = NumberPurchaseResult::ambiguous('timeout');
    $failed = NumberPurchaseResult::failed(NumberPurchaseOutcome::NoStock, 'no_stock');

    expect($ambiguous->outcome)->toBe(NumberPurchaseOutcome::Ambiguous)
        ->and($failed->outcome)->toBe(NumberPurchaseOutcome::NoStock);

    expect(fn () => NumberPurchaseResult::failed(NumberPurchaseOutcome::Ambiguous))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => NumberPurchaseResult::failed(NumberPurchaseOutcome::Allocated))
        ->toThrow(InvalidArgumentException::class);
});
