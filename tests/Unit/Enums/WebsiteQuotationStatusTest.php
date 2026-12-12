<?php

use App\Enums\WebsiteQuotationStatus;

it('treats sent and viewed quotations as open', function () {
    expect(WebsiteQuotationStatus::Sent->isOpen())->toBeTrue()
        ->and(WebsiteQuotationStatus::Viewed->isOpen())->toBeTrue()
        ->and(WebsiteQuotationStatus::Draft->isOpen())->toBeFalse()
        ->and(WebsiteQuotationStatus::Accepted->isOpen())->toBeFalse();
});
