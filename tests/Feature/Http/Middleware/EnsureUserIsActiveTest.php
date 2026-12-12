<?php

use App\Models\User;

it('logs out non-active users with a status-specific explanation', function (string $status, string $reason) {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['status' => $status])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', $reason);

    $this->assertGuest();

    $this->get(route('login'))
        ->assertOk()
        ->assertSeeText($reason);
})->with([
    'suspended account' => ['suspended', 'Your account is suspended. Contact support for assistance.'],
    'banned account' => ['banned', 'Your account has been permanently banned.'],
    'unrecognized status' => ['pending', 'Your account cannot access this area.'],
]);

it('returns a JSON error and logs out a non-active user', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['status' => 'banned'])->save();

    $this->actingAs($user)
        ->getJson(route('dashboard'))
        ->assertForbidden()
        ->assertJson([
            'error' => 'ACCOUNT_NOT_ACTIVE',
            'message' => 'Your account has been permanently banned.',
        ]);

    $this->assertGuest();
});

it('allows active users to continue', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
});
