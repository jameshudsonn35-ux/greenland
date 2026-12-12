<?php

use App\Enums\NumberActivationStatus;
use App\Support\Numbers\NumberUi;

it('builds a flag emoji from an ISO code', function () {
    expect(NumberUi::flag('ng'))->toBe('🇳🇬')
        ->and(NumberUi::flag('N1'))->toBe('')
        ->and(NumberUi::flag(null))->toBe('');
});

it('normalises dial codes', function () {
    expect(NumberUi::dial('234'))->toBe('+234')
        ->and(NumberUi::dial('+1-684'))->toBe('+1 684')
        ->and(NumberUi::dial(null))->toBe('');
});

it('formats money from the decimal string', function () {
    expect(NumberUi::money('0.085', 'USD'))->toBe('$0.085')
        ->and(NumberUi::money('1.5', 'USD'))->toBe('$1.50')
        ->and(NumberUi::money('12', 'USD'))->toBe('$12.00')
        ->and(NumberUi::money('1234.5000', 'NGN'))->toBe('NGN 1,234.50')
        ->and(NumberUi::money('abc', 'USD'))->toBe('—')
        ->and(NumberUi::money(null, 'USD'))->toBe('—');
});

it('groups statuses for the page', function () {
    expect(NumberUi::status(NumberActivationStatus::WaitingForSms)['group'])->toBe('waiting')
        ->and(NumberUi::status(NumberActivationStatus::SmsReceived)['group'])->toBe('received')
        ->and(NumberUi::status(NumberActivationStatus::Cancelled)['group'])->toBe('closed')
        ->and(NumberUi::status(NumberActivationStatus::NeedsReview)['group'])->toBe('review');
});

it('resolves tab filters to real enum values', function () {
    $active = NumberUi::statusValuesForGroups(NumberUi::tabGroups('active'));

    expect($active)->toContain(NumberActivationStatus::WaitingForSms->value)
        ->and($active)->not->toContain(NumberActivationStatus::Cancelled->value)
        ->and(NumberUi::tabGroups('all'))->toBeNull();
});