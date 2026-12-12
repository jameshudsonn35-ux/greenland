<?php

use App\Enums\TopupOrderStatus;

it('allows pending orders to start processing without skipping provider submission', function () {
    expect(TopupOrderStatus::Pending->canTransitionTo(TopupOrderStatus::Processing))->toBeTrue()
        ->and(TopupOrderStatus::Pending->canTransitionTo(TopupOrderStatus::Completed))->toBeFalse();
});

it('allows reconciliation to resolve and keeps terminal orders closed', function () {
    expect(TopupOrderStatus::Reconciling->canTransitionTo(TopupOrderStatus::Completed))->toBeTrue()
        ->and(TopupOrderStatus::Completed->isTerminal())->toBeTrue()
        ->and(TopupOrderStatus::Failed->isTerminal())->toBeTrue();
});
