<?php

use App\Models\User;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk()
        ->assertSee('Search your workspace')
        ->assertSee('Confirm your password')
        ->assertSee('Confirm with passkey');
});
