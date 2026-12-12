<?php

use App\Models\Country;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen renders country options from a database cache hit', function () {
    Cache::setDefaultDriver('database');
    Cache::forgetDriver('database');

    Country::create(['iso2' => 'NG', 'name' => 'Nigeria']);

    Setting::create([
        'key' => 'registration.captcha_mode',
        'value' => 'off',
        'type' => 'select',
        'label' => 'CAPTCHA mode',
    ]);

    $this->get(route('register'))->assertOk();

    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('name="' . config('registration.challenge_field') . '"', false)
        ->assertSee('value="NG"', false)
        ->assertSee('Nigeria');
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});
