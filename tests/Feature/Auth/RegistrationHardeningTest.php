<?php

use App\Models\Country;
use App\Models\ReferralAttribution;
use App\Models\ReferralCode;
use App\Models\RegistrationBlock;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserConsent;
use App\Support\Registration\Fingerprint;

/** A valid, ready-to-use form token in the session (30 seconds old, so the minimum fill time has passed). */
function challengeSession(string $token = 'test-challenge', int $ageSeconds = 30): array
{
    return ['registration.challenges' => [
        hash('sha256', $token) => ['at' => now()->subSeconds($ageSeconds)->timestamp, 'provider' => null],
    ]];
}

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name'                  => 'Ada Lovelace',
        'username'              => 'ada_l',
        'email'                 => 'ada@example.com',
        'password'              => 'Str0ng-Passw0rd!x',
        'password_confirmation' => 'Str0ng-Passw0rd!x',
        'country_code'          => 'NG',
        'terms'                 => '1',
        'privacy'               => '1',
        'age_confirmation'      => '1',
        config('registration.challenge_field') => 'test-challenge',
    ], $overrides);
}

beforeEach(function () {
    Country::create(['iso2' => 'NG', 'name' => 'Nigeria']);
});

it('registers a user and records consent, a referral code and notification preferences', function () {
    $this->withSession(challengeSession())->post(route('register.store'), registrationPayload() + ['marketing' => '1'])
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'ada@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->referral_code)->toHaveLength(8)
        ->and($user->privacy_accepted_at)->not->toBeNull()
        ->and($user->registration_ip_hash)->not->toBeNull()
        ->and($user->email_canonical)->toBe('ada@example.com');

    expect(UserConsent::where('user_id', $user->id)->pluck('type')->all())
        ->toContain('privacy', 'terms', 'age_confirmation', 'marketing');

    $this->assertAuthenticated();
});

it('rejects a filled honeypot without creating a user', function () {
    $this->withSession(challengeSession())
        ->post(route('register.store'), registrationPayload([config('registration.honeypot_field') => 'http://spam.example']))
        ->assertSessionHasErrors('registration');

    expect(User::count())->toBe(0);
});

it('rejects a form submitted faster than a human could', function () {
    $this->withSession(challengeSession('test-challenge', 1))
        ->post(route('register.store'), registrationPayload())
        ->assertSessionHasErrors('registration');

    expect(User::count())->toBe(0);
});

it('rejects a missing or unknown form token', function () {
    $this->post(route('register.store'), registrationPayload())->assertSessionHasErrors('registration');

    expect(User::count())->toBe(0);
});

it('does not allow a form token to be used twice', function () {
    $this->withSession(challengeSession())->post(route('register.store'), registrationPayload())->assertSessionHasNoErrors();
    auth()->logout();

    $this->post(route('register.store'), registrationPayload(['email' => 'second@example.com', 'username' => 'second_user']))
        ->assertSessionHasErrors('registration');
});

it('requires the privacy policy to be accepted', function () {
    $payload = registrationPayload();
    unset($payload['privacy']);

    $this->withSession(challengeSession())->post(route('register.store'), $payload)->assertSessionHasErrors('privacy');

    expect(User::count())->toBe(0);
});

it('rejects disposable email domains', function () {
    RegistrationBlock::create(['kind' => 'email_domain', 'value' => 'mailinator.com']);

    $this->withSession(challengeSession())
        ->post(route('register.store'), registrationPayload(['email' => 'someone@mailinator.com']))
        ->assertSessionHasErrors('email');
});

it('rejects Gmail aliases of an existing account', function () {
    User::factory()->create(['email' => 'john.doe@gmail.com']);

    $this->withSession(challengeSession())
        ->post(route('register.store'), registrationPayload(['email' => 'johndoe+promo@gmail.com']))
        ->assertSessionHasErrors('email');
});

it('rejects reserved usernames and passwords that contain the name', function () {
    $this->withSession(challengeSession())
        ->post(route('register.store'), registrationPayload(['username' => 'admin']))
        ->assertSessionHasErrors('username');

    $this->withSession(challengeSession())
        ->post(route('register.store'), registrationPayload(['password' => 'Lovelace-2026-Ok!', 'password_confirmation' => 'Lovelace-2026-Ok!']))
        ->assertSessionHasErrors('password');
});

it('blocks a network that has been banned', function () {
    RegistrationBlock::create(['kind' => 'ip_hash', 'value' => Fingerprint::hash('127.0.0.1')]);

    $this->withSession(challengeSession())->post(route('register.store'), registrationPayload())
        ->assertSessionHasErrors('registration');

    expect(User::count())->toBe(0);
});

it('rate limits repeated attempts from one IP', function () {
    Setting::create(['key' => 'registration.attempts_per_ip_per_hour', 'value' => '2', 'type' => 'number', 'label' => 'x']);

    $this->post(route('register.store'), registrationPayload());
    $this->post(route('register.store'), registrationPayload());
    $this->post(route('register.store'), registrationPayload())->assertSessionHasErrors('registration');

    expect(session('errors')->first('registration'))->toContain('Too many');
});

it('records a referral attribution when referrals are enabled', function () {
    Setting::create(['key' => 'referrals.enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'x']);

    $referrer = User::factory()->create();
    ReferralCode::create(['user_id' => $referrer->id, 'code' => 'ABCD2345']);

    $this->withSession(challengeSession())
        ->post(route('register.store'), registrationPayload(['referral_code' => 'abcd2345']))
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'ada@example.com')->first();

    expect(ReferralAttribution::where('referred_user_id', $user->id)->value('status'))->toBe('attributed')
        ->and($user->referred_by)->toBe($referrer->id)
        ->and(ReferralCode::where('code', 'ABCD2345')->value('uses_count'))->toBe(1);
});