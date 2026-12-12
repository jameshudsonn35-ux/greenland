<?php

use App\Livewire\Topups\TopupsHub;
use App\Models\Provider;
use App\Models\ProviderCapability;
use App\Models\User;
use Database\Seeders\ProviderCatalogSeeder;
use Livewire\Livewire;

it('redirects guests to the login page', function (): void {
    $this->get(route('topups.index'))
        ->assertRedirect(route('login'));
});

it('renders a styled top-up page while checkout is disabled', function (): void {
    config(['topups.checkout_enabled' => false]);

    $this->actingAs(User::factory()->create())
        ->get(route('topups.index'))
        ->assertOk()
        ->assertSee('Airtime & data top-up')
        ->assertSee('Top-ups are not available yet')
        ->assertSee('role="alert"', false)
        ->assertSee('How it works')
        ->assertSee('No top-ups yet');
});

it('renders configurable explanatory copy', function (): void {
    config([
        'topups.checkout_enabled' => false,
        'topups.copy.send_description' => 'Custom top-up guidance for this page.',
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('topups.index'))
        ->assertOk()
        ->assertSee('Custom top-up guidance for this page.')
        ->assertDontSee('Choose a country, verify the number');
});

it('does not expose a purchase action while top-ups are unavailable', function (): void {
    config(['topups.checkout_enabled' => false]);

    Livewire::actingAs(User::factory()->create())
        ->test(TopupsHub::class)
        ->assertSet('checkoutEnabled', false)
        ->assertSee('No top-up payment can be made')
        ->assertDontSee('Pay now');
});

it('registers top-up providers as disabled candidates without a default', function (): void {
    $this->seed(ProviderCatalogSeeder::class);

    $providers = Provider::query()
        ->whereIn('slug', ['ding', 'reloadly', 'dt_one'])
        ->with(['capabilities' => fn ($query) => $query->where('capability', 'topup')])
        ->get()
        ->keyBy('slug');

    expect($providers)->toHaveCount(3);

    foreach ($providers as $provider) {
        expect($provider->is_enabled)->toBeFalse()
            ->and($provider->adapter_class)->toBeNull()
            ->and($provider->capabilities)->toHaveCount(1)
            ->and($provider->capabilities->first()->is_enabled)->toBeFalse()
            ->and($provider->capabilities->first()->is_default)->toBeFalse();
    }

    expect(ProviderCapability::query()
        ->where('capability', 'topup')
        ->where('is_default', true)
        ->exists())->toBeFalse();
});
