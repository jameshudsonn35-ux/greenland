<?php

use App\Enums\NumberRentalStatus;

it('allows a pending rental to become active but not expire directly', function () {
    expect(NumberRentalStatus::Pending->canTransitionTo(NumberRentalStatus::Active))->toBeTrue()
        ->and(NumberRentalStatus::Pending->canTransitionTo(NumberRentalStatus::Expired))->toBeFalse();
});

it('allows an active rental to expire and treats expired rentals as terminal', function () {
    expect(NumberRentalStatus::Active->canTransitionTo(NumberRentalStatus::Expired))->toBeTrue()
        ->and(NumberRentalStatus::Expired->isTerminal())->toBeTrue();
});
