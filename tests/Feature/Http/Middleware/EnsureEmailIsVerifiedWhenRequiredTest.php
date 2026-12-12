<?php

use App\Models\Setting;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

function setEmailVerificationSetting(bool $required): void
{
    Setting::query()->updateOrCreate(
        ['key' => 'auth.email_verification_required'],
        [
            'value' => $required ? '1' : '0',
            'type' => 'boolean',
            'group' => 'security',
            'label' => 'Require Email Verification',
            'is_public' => false,
            'sort_order' => 1,
            'default_value' => '1',
        ],
    );
}

it('redirects an unverified user when email verification is required', function () {
    setEmailVerificationSetting(true);
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'Please verify your email address to continue.');

    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSeeText('Please verify your email address to continue.');
});

it('requires email verification by default when the setting is missing', function () {
    Setting::query()->where('key', 'auth.email_verification_required')->delete();
    Setting::flush();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertRedirect(route('verification.notice'));
});

it('allows an unverified user through when email verification is disabled', function () {
    setEmailVerificationSetting(false);
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertOk();
});

it('returns a JSON error for an unverified user when required', function () {
    setEmailVerificationSetting(true);
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->getJson(route('appearance.edit'))
        ->assertForbidden()
        ->assertJson([
            'error' => 'EMAIL_NOT_VERIFIED',
            'message' => 'Your email address is not verified.',
            'verify_url' => route('verification.notice'),
        ]);
});
