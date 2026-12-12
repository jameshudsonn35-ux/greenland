<?php

use App\Livewire\Numbers\NumbersHub;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests to the login page', function () {
    $this->get(route('numbers.index'))->assertRedirect(route('login'));
});

it('renders for a signed-in user', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('numbers.index'))
        ->assertOk()
        ->assertSee('Temporary numbers');
});

it('ignores countries that are not offered', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(NumbersHub::class)
        ->call('pickCountry', 'ZZ')
        ->assertSet('countryIso', null);
});

it('will not open an order that does not exist for this user', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(NumbersHub::class)
        ->call('openOrder', 999999)
        ->assertSet('currentId', null);
});

it('does not let the browser set locked selection state', function () {
    expect(fn () => Livewire::actingAs(User::factory()->create())
        ->test(NumbersHub::class)
        ->set('currentId', 1))->toThrow(Exception::class);
});

it('falls back to the all tab for an unknown tab value', function () {
    Livewire::actingAs(User::factory()->create())
        ->withQueryParams(['tab' => 'nonsense'])
        ->test(NumbersHub::class)
        ->assertSet('tab', 'all');
});
