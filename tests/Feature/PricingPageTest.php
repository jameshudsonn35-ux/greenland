<?php

use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;

it('shows public plans with their current prices, commissions, and features', function (): void {
    $this->seed(CurrencySeeder::class);
    $this->seed(SellerPlanSeeder::class);
    SellerPlan::query()->where('slug', 'starter')->update(['commission_rate' => '10.1234']);
    $this->withoutVite();

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('A plan that grows with your shop.')
        ->assertSee('Starter')
        ->assertSee('$10.00')
        ->assertSee('Professional')
        ->assertSee('$25.00')
        ->assertSee('Business')
        ->assertSee('$60.00')
        ->assertSee('10.00%')
        ->assertSee('10.1234%')
        ->assertSee('Unlimited')
        ->assertSee('Active listings')
        ->assertSee('Prices and included features are subject to the active plan terms shown before subscription.');
});

it('hides plans without an eligible monthly price and shows the empty state when none remain', function (): void {
    $this->seed(CurrencySeeder::class);
    $this->seed(SellerPlanSeeder::class);
    SellerPlan::query()->where('slug', 'professional')->update(['is_public' => false]);
    SellerPlan::query()->where('slug', 'business')->update(['is_active' => false]);
    SellerPlanPrice::query()
        ->whereHas('plan', fn ($query) => $query->where('slug', 'starter'))
        ->update(['is_active' => false]);
    $this->withoutVite();

    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee('Plans are being updated.')
        ->assertSee('There are no public seller plans available right now.')
        ->assertDontSee('$10.00')
        ->assertDontSee('$25.00')
        ->assertDontSee('$60.00');
});
