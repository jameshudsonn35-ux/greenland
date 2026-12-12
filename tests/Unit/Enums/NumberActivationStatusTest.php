<?php

use App\Enums\NumberActivationStatus;

it('allows a pending activation to start but not skip the provider request', function () {
    expect(NumberActivationStatus::Pending->canTransitionTo(NumberActivationStatus::Requesting))->toBeTrue()
        ->and(NumberActivationStatus::Pending->canTransitionTo(NumberActivationStatus::Completed))->toBeFalse();
});

it('does not allow terminal activations to transition again', function () {
    expect(NumberActivationStatus::Completed->isTerminal())->toBeTrue()
        ->and(NumberActivationStatus::Cancelled->isTerminal())->toBeTrue()
        ->and(NumberActivationStatus::NeedsReview->isTerminal())->toBeFalse();
});

it('polls only states that expect provider SMS activity', function () {
    expect(NumberActivationStatus::WaitingForSms->shouldPoll())->toBeTrue()
        ->and(NumberActivationStatus::SmsReceived->shouldPoll())->toBeTrue()
        ->and(NumberActivationStatus::WaitingForRetry->shouldPoll())->toBeTrue()
        ->and(NumberActivationStatus::NeedsReview->shouldPoll())->toBeFalse();
});
