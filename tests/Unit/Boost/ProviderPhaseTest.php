<?php

use App\Services\Boost\Data\ProviderPhase;

it('maps provider statuses and never assumes success', function (string $raw, ProviderPhase $expected) {
    expect(ProviderPhase::fromRaw($raw))->toBe($expected);
})->with([
    ['Pending', ProviderPhase::Pending],
    ['In progress', ProviderPhase::InProgress],
    ['In_Progress', ProviderPhase::InProgress],
    ['Processing', ProviderPhase::InProgress],
    ['Completed', ProviderPhase::Completed],
    ['Partial', ProviderPhase::Partial],
    ['Canceled', ProviderPhase::Canceled],
    ['Cancelled', ProviderPhase::Canceled],
    ['Fail', ProviderPhase::Failed],
    ['Refunded?', ProviderPhase::Unknown],
    ['', ProviderPhase::Unknown],
]);

it('knows which phases are final', function () {
    expect(ProviderPhase::Completed->isTerminal())->toBeTrue()
        ->and(ProviderPhase::Partial->isTerminal())->toBeTrue()
        ->and(ProviderPhase::InProgress->isTerminal())->toBeFalse()
        ->and(ProviderPhase::Unknown->isTerminal())->toBeFalse();
});