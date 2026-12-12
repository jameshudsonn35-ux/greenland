<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Personal details')
        ->assertSee('Account verification')
        ->assertSee('Two-factor authentication')
        ->assertSee('Settings sections')
        ->assertSee('profile-avatar');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'Test@Example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->email)->toEqual('test@example.com');

    $this->post(route('logout'));

    $this->withSession(loginChallengeSession())
        ->post(route('login.store'), loginPayload([
            'email' => 'Test@Example.com',
            'password' => 'password',
        ]));

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'Taken@Example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['email']);
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('profile details can update username phone country and display currency', function () {
    DB::table('countries')->insert([
        'iso2' => 'US',
        'name' => 'United States',
        'is_active' => true,
        'risk_level' => 'standard',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('currencies')->insert([
        'code' => 'CAD',
        'name' => 'Canadian Dollar',
        'symbol' => 'C$',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('username', 'alex_2026')
        ->set('phone', '+1 555 0100')
        ->set('country_code', 'US')
        ->set('display_currency', 'CAD')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->only(['username', 'phone', 'country_code', 'display_currency']))
        ->toBe([
            'username' => 'alex_2026',
            'phone' => '+1 555 0100',
            'country_code' => 'US',
            'display_currency' => 'CAD',
        ]);
});

test('profile rejects inactive country and currency selections', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('country_code', 'ZZ')
        ->set('display_currency', 'ZZZ')
        ->call('updateProfileInformation')
        ->assertHasErrors(['country_code', 'display_currency']);

    expect($user->refresh()->country_code)->toBeNull()
        ->and($user->display_currency)->toBe('USD');
});

test('profile picture uploads replace the previous stored photo', function () {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/previous.png', 'previous image');

    $user = User::factory()->create(['avatar' => 'avatars/previous.png']);

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('avatarUpload', UploadedFile::fake()->image('profile.png'))
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $avatarPath = $user->refresh()->avatar;

    expect($avatarPath)->toStartWith('avatars/')
        ->and($avatarPath)->not->toBe('avatars/previous.png');

    Storage::disk('public')->assertExists($avatarPath);
    Storage::disk('public')->assertMissing('avatars/previous.png');
});

test('users must confirm their password before signing out other sessions', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $this->actingAs($user);

    $currentSessionId = session()->getId();
    $otherSessionId = Str::random(40);
    $anotherUsersSessionId = Str::random(40);
    $lastActivity = now()->timestamp;

    DB::table('sessions')->insert([
        [
            'id' => $currentSessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Current browser',
            'payload' => '{}',
            'last_activity' => $lastActivity,
        ],
        [
            'id' => $otherSessionId,
            'user_id' => $user->id,
            'ip_address' => '192.0.2.1',
            'user_agent' => 'Other browser',
            'payload' => '{}',
            'last_activity' => $lastActivity,
        ],
        [
            'id' => $anotherUsersSessionId,
            'user_id' => $anotherUser->id,
            'ip_address' => null,
            'user_agent' => null,
            'payload' => '{}',
            'last_activity' => $lastActivity,
        ],
    ]);

    $component = Livewire::test('pages::settings.security')
        ->set('current_password', 'incorrect-password')
        ->call('logoutOtherSessions')
        ->assertHasErrors(['current_password']);

    expect(DB::table('sessions')->where('id', $otherSessionId)->exists())->toBeTrue();

    $component
        ->set('current_password', 'password')
        ->call('logoutOtherSessions')
        ->assertHasNoErrors();

    expect(DB::table('sessions')->where('id', $currentSessionId)->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', $otherSessionId)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', $anotherUsersSessionId)->exists())->toBeTrue();
});

test('unverified email settings link to the verification page', function () {
    $this->actingAs($user = User::factory()->unverified()->create());

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee(route('verification.notice'), false)
        ->assertSee('Open verification');
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
