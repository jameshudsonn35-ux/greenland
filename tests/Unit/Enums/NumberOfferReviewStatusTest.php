<?php

use App\Enums\NumberOfferReviewStatus;

it('requires offers to pass review before they can be approved', function () {
    expect(NumberOfferReviewStatus::Draft->canTransitionTo(NumberOfferReviewStatus::PendingReview))->toBeTrue()
        ->and(NumberOfferReviewStatus::Draft->canTransitionTo(NumberOfferReviewStatus::Approved))->toBeFalse()
        ->and(NumberOfferReviewStatus::Approved->isSellable())->toBeTrue()
        ->and(NumberOfferReviewStatus::Suspended->isSellable())->toBeFalse();
});
