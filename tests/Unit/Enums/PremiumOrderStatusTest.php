<?php

use App\Enums\PremiumOrderStatus;

it('only permits documented transitions from queued orders', function () {
    expect(PremiumOrderStatus::Queued->canTransitionTo(PremiumOrderStatus::Processing))->toBeTrue()
        ->and(PremiumOrderStatus::Queued->canTransitionTo(PremiumOrderStatus::Completed))->toBeFalse();
});

it('only allows customers to cancel queued orders', function () {
    expect(PremiumOrderStatus::Queued->customerCanCancel())->toBeTrue()
        ->and(PremiumOrderStatus::Processing->customerCanCancel())->toBeFalse();
});

it('lists all non-final order statuses as active', function () {
    expect(PremiumOrderStatus::activeValues())->toBe([
        'queued',
        'processing',
        'awaiting_recipient',
        'manual_review',
    ]);
});
