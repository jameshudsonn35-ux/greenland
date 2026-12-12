<?php

use App\Enums\NumberRefundState;

it('moves refunds from pending through initiation and completion', function () {
    expect(NumberRefundState::Pending->canTransitionTo(NumberRefundState::Initiated))->toBeTrue()
        ->and(NumberRefundState::Initiated->canTransitionTo(NumberRefundState::Completed))->toBeTrue()
        ->and(NumberRefundState::Initiated->canTransitionTo(NumberRefundState::Pending))->toBeFalse();
});

it('does not reopen completed or denied refunds', function () {
    expect(NumberRefundState::Completed->allowedTransitions())->toBe([])
        ->and(NumberRefundState::Denied->allowedTransitions())->toBe([]);
});
