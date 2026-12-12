<?php

use App\Enums\GiftCardOrderStatus;
use Tests\TestCase;

uses(TestCase::class);

it('describes the gift card funding flow', function () {
    expect(GiftCardOrderStatus::AwaitingFunding->label())->toBe('Awaiting payment')
        ->and(GiftCardOrderStatus::Delivered->label())->toBe('Card delivered');
});

it('treats refunded and completed gift cards as terminal UI states', function () {
    expect(GiftCardOrderStatus::Completed->value)->toBe('completed')
        ->and(GiftCardOrderStatus::Refunded->value)->toBe('refunded');
});
