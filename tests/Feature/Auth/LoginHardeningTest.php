<?php

use App\Models\LoginAttempt;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AccountTemporarilyLocked;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

const GOOD_PASSWORD = 'Correct-Horse-9!';

beforeEach(function () {
    Cache::flush();   // settings cache and rate-limit counters must not leak between tests
});

function makeUser(array $overrides = []): User
{
    return User::factory()->create(array_merge(['password' => Hash::make(GOOD_PASSWORD)], $overrides));
}

function attemptLogin(string $email, string $password, array $extra = [], ?string $provider = null)
{
    return test()->withSession(loginChallengeSession('login-challenge', 30, $provider))
        ->post(route('login.store'), loginPayload(['email' => $email, 'password' => $password] + $extra));
}

it('signs in with the right password and records the login', function () {
    $user = makeUser();

    attemptLogin($user->email, GOOD_PASSWORD)->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
    $fresh = $user->fresh();

    expect($fresh->last_login_at)->not->toBeNull()
        ->and($fresh->last_login_ip)->not->toBeNull()
        ->and($fresh->failed_login_attempts)->toBe(0);

    expect(LoginAttempt::where('user_id', $user->id)->where('outcome', 'success')->exists())->toBeTrue();
});

it('gives the same error for an unknown email and a wrong password', function () {
    $user = makeUser();

    attemptLogin($user->email, 'wrong-password-1')->assertSessionHasErrors('email');
    $wrong = session('errors')->first('email');

    attemptLogin('nobody@example.com', 'wrong-password-1')->assertSessionHasErrors('email');
    $unknown = session('errors')->first('email');

    expect($wrong)->toBe($unknown);
    $this->assertGuest();
});

it('rejects a filled honeypot', function () {
    $user = makeUser();

    attemptLogin($user->email, GOOD_PASSWORD, [config('login.honeypot_field') => 'http://spam.example'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects a missing or reused form token', function () {
    $user = makeUser();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => GOOD_PASSWORD])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects a form submitted faster than the minimum', function () {
    Setting::create(['key' => 'login.min_form_seconds', 'value' => '5', 'type' => 'number', 'label' => 'x']);
    $user = makeUser();

    $this->withSession(loginChallengeSession('login-challenge', 0))
        ->post(route('login.store'), loginPayload(['email' => $user->email, 'password' => GOOD_PASSWORD]))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('locks an account after repeated wrong passwords and emails the owner', function () {
    Notification::fake();
    Setting::create(['key' => 'auth.max_login_attempts', 'value' => '3', 'type' => 'number', 'label' => 'x']);
    $user = makeUser();

    foreach (range(1, 3) as $i) {
        attemptLogin($user->email, 'wrong-password-' . $i);
    }

    expect($user->fresh()->locked_until)->not->toBeNull()
        ->and($user->fresh()->locked_until->isFuture())->toBeTrue();

    Notification::assertSentTo($user, AccountTemporarilyLocked::class);

    // Even the correct password is refused while locked, with the same generic error.
    attemptLogin($user->email, GOOD_PASSWORD)->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('lets the user in again once the lock has expired', function () {
    $user = makeUser(['locked_until' => now()->subMinute(), 'failed_login_attempts' => 5]);

    attemptLogin($user->email, GOOD_PASSWORD)->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->locked_until)->toBeNull();
});

it('only reveals a suspended account when the password is right', function () {
    $user = makeUser(['status' => 'suspended']);

    attemptLogin($user->email, 'wrong-password-1')->assertSessionHasErrors('email');
    $wrong = session('errors')->first('email');

    attemptLogin($user->email, GOOD_PASSWORD)->assertSessionHasErrors('email');
    $right = session('errors')->first('email');

    expect($wrong)->not->toContain('suspended')
        ->and($right)->toContain('suspended');
    $this->assertGuest();
});

it('rate limits bursts from one IP', function () {
    Setting::create(['key' => 'login.attempts_per_ip_per_minute', 'value' => '5', 'type' => 'number', 'label' => 'x']);

    foreach (range(1, 5) as $i) {
        attemptLogin('nobody' . $i . '@example.com', 'wrong-password-1');
    }

    attemptLogin('nobody9@example.com', 'wrong-password-1')->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Too many');
});

it('requires and verifies the CAPTCHA when the mode is always', function () {
    config([
        'captcha.providers.turnstile.site_key' => 'site-key',
        'captcha.providers.turnstile.secret' => 'secret-key',
    ]);
    Setting::create(['key' => 'login.captcha_mode', 'value' => 'always', 'type' => 'select', 'label' => 'x']);
    $user = makeUser();

    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'hostname' => 'localhost'])]);

    attemptLogin($user->email, GOOD_PASSWORD, ['cf-turnstile-response' => 'token'], 'turnstile')
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

it('refuses a sign-in when the CAPTCHA fails', function () {
    config([
        'captcha.providers.turnstile.site_key' => 'site-key',
        'captcha.providers.turnstile.secret' => 'secret-key',
    ]);
    Setting::create(['key' => 'login.captcha_mode', 'value' => 'always', 'type' => 'select', 'label' => 'x']);
    $user = makeUser();

    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

    attemptLogin($user->email, GOOD_PASSWORD, ['cf-turnstile-response' => 'bad'], 'turnstile')
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});