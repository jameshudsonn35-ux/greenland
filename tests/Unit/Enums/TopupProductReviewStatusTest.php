<?php

use App\Enums\TopupProductReviewStatus;

it('requires review approval before a product can be published', function () {
    expect(TopupProductReviewStatus::PendingReview->canTransitionTo(TopupProductReviewStatus::Approved))->toBeTrue()
        ->and(TopupProductReviewStatus::PendingReview->canTransitionTo(TopupProductReviewStatus::Suspended))->toBeFalse()
        ->and(TopupProductReviewStatus::Approved->isSellable())->toBeTrue()
        ->and(TopupProductReviewStatus::Draft->isSellable())->toBeFalse();
});
