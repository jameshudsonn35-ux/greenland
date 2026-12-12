<?php

use App\Enums\WebsiteProjectStatus;

it('marks only completed rejected and cancelled projects as terminal', function () {
    expect(WebsiteProjectStatus::Completed->isTerminal())->toBeTrue()
        ->and(WebsiteProjectStatus::Rejected->isTerminal())->toBeTrue()
        ->and(WebsiteProjectStatus::Cancelled->isTerminal())->toBeTrue()
        ->and(WebsiteProjectStatus::InDevelopment->isTerminal())->toBeFalse();
});

it('identifies project stages that need customer action', function () {
    expect(WebsiteProjectStatus::NeedsInformation->waitingOnCustomer())->toBeTrue()
        ->and(WebsiteProjectStatus::QuoteSent->waitingOnCustomer())->toBeTrue()
        ->and(WebsiteProjectStatus::AwaitingPayment->waitingOnCustomer())->toBeTrue()
        ->and(WebsiteProjectStatus::Submitted->waitingOnCustomer())->toBeFalse();
});
