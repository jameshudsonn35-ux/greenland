<?php

use App\Models\PremiumPlan;
use App\Support\Premium\RecipientSchema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('rejects recipient fields that request account credentials', function () {
    expect(fn () => RecipientSchema::assertSafeDefinition([
        ['key' => 'password', 'label' => 'Account password', 'type' => 'text'],
    ]))->toThrow(InvalidArgumentException::class);
});

it('requires recipient fields before validating an order', function () {
    $plan = new PremiumPlan(['recipient_fields' => []]);

    expect(fn () => RecipientSchema::validate($plan, []))
        ->toThrow(InvalidArgumentException::class);
});

it('normalizes configured recipient fields and ignores unexpected input', function () {
    $plan = new PremiumPlan([
        'recipient_fields' => [
            ['key' => 'username', 'label' => 'Account username', 'type' => 'username', 'primary' => true],
            ['key' => 'phone', 'label' => 'Phone number', 'type' => 'phone'],
        ],
        'supported_regions' => ['US', 'GB'],
    ]);

    $recipient = RecipientSchema::validate($plan, [
        'recipient' => [
            'username' => '@@Account_One',
            'phone' => '00 1 (212) 555-0100',
            'password' => 'must be ignored',
        ],
        'region' => 'us',
    ]);

    expect($recipient)->toBe([
        'values' => [
            'username' => 'Account_One',
            'phone' => '+12125550100',
        ],
        'region' => 'US',
        'primary_type' => 'username',
        'primary' => 'Account_One',
    ]);
});

it('rejects links whose host only resembles an approved platform', function () {
    $plan = new PremiumPlan([
        'recipient_fields' => [
            [
                'key' => 'profile_url',
                'label' => 'Profile link',
                'type' => 'url',
                'hosts' => ['instagram.com'],
            ],
        ],
    ]);

    expect(fn () => RecipientSchema::validate($plan, [
        'recipient' => ['profile_url' => 'https://instagram.com.attacker.example/profile'],
    ]))->toThrow(ValidationException::class);
});

it('rejects private access tokens in recipient links', function () {
    $plan = new PremiumPlan([
        'recipient_fields' => [
            [
                'key' => 'profile_url',
                'label' => 'Profile link',
                'type' => 'url',
                'hosts' => ['instagram.com'],
            ],
        ],
    ]);

    expect(fn () => RecipientSchema::validate($plan, [
        'recipient' => ['profile_url' => 'https://instagram.com/alice?access_token=private'],
    ]))->toThrow(ValidationException::class);
});

it('rejects unknown recipient configuration properties', function () {
    expect(fn () => RecipientSchema::assertSafeDefinition([
        [
            'key' => 'username',
            'label' => 'Account username',
            'type' => 'username',
            'provider_secret_field' => 'api_key',
        ],
    ]))->toThrow(InvalidArgumentException::class);
});
