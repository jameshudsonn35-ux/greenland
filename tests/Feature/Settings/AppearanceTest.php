<?php

use App\Models\User;

test('appearance settings show the available themes', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertSee('Settings sections')
        ->assertSee('Color theme')
        ->assertSee('Light')
        ->assertSee('Dark')
        ->assertSee('System')
        ->assertSee(route('profile.edit'), false)
        ->assertSee(route('security.edit'), false);
});
