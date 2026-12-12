<?php

use App\Models\SellerPlan;
use App\Models\SellerPlanFeature;
use App\Models\SellerPlanPrice;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;

it('seeds seller plans idempotently and versions terms when a price changes', function (): void {
    $this->seed(CurrencySeeder::class);
    $this->seed(SellerPlanSeeder::class);

    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    expect($plan->version)->toBe(1);
    $this->assertDatabaseCount('seller_plans', 3);
    $this->assertDatabaseCount('seller_plan_features', 21);
    $this->assertDatabaseCount('seller_plan_prices', 3);

    $this->seed(SellerPlanSeeder::class);

    $plan->refresh();
    expect($plan->version)->toBe(1);
    $this->assertDatabaseCount('seller_plans', 3);
    $this->assertDatabaseCount('seller_plan_features', 21);
    $this->assertDatabaseCount('seller_plan_prices', 3);

    $definitions = config('greenland.seller_plans');
    $definitions[0]['prices'][0]['amount'] = '12.34';
    config(['greenland.seller_plans' => $definitions]);
    $this->seed(SellerPlanSeeder::class);

    $plan->refresh();
    expect($plan->version)->toBe(2);
    $this->assertDatabaseHas('seller_plan_prices', [
        'seller_plan_id' => $plan->id,
        'amount' => '10.00000000',
        'is_active' => false,
    ]);
    $this->assertDatabaseHas('seller_plan_prices', [
        'seller_plan_id' => $plan->id,
        'amount' => '12.34000000',
        'is_active' => true,
        'effective_to' => null,
    ]);
    expect(
        SellerPlanPrice::query()
            ->where('seller_plan_id', $plan->id)
            ->where('is_active', true)
            ->count(),
    )->toBe(1);
    expect(SellerPlanFeature::query()->where('seller_plan_id', $plan->id)->count())->toBe(7);
    $this->assertDatabaseHas('seller_plan_features', [
        'seller_plan_id' => $plan->id,
        'feature_key' => 'p2p_listings',
        'value_type' => 'boolean',
        'bool_value' => true,
    ]);
    $this->assertDatabaseHas('seller_plan_features', [
        'seller_plan_id' => $plan->id,
        'feature_key' => 'gift_card_listings',
        'value_type' => 'boolean',
        'bool_value' => true,
    ]);
    foreach (SellerPlan::query()->where('slug', '!=', 'starter')->get() as $otherPlan) {
        $this->assertDatabaseHas('seller_plan_features', [
            'seller_plan_id' => $otherPlan->id,
            'feature_key' => 'p2p_listings',
            'value_type' => 'boolean',
            'bool_value' => true,
        ]);
        $this->assertDatabaseHas('seller_plan_features', [
            'seller_plan_id' => $otherPlan->id,
            'feature_key' => 'gift_card_listings',
            'value_type' => 'boolean',
            'bool_value' => true,
        ]);
    }
});

it('rejects invalid configured prices without persisting partial seller plans', function (): void {
    $this->seed(CurrencySeeder::class);
    $definitions = config('greenland.seller_plans');
    $definitions[0]['prices'][0]['amount'] = '10.001';
    config(['greenland.seller_plans' => $definitions]);

    expect(fn () => $this->seed(SellerPlanSeeder::class))
        ->toThrow(InvalidArgumentException::class, 'invalid monthly price amount');

    $this->assertDatabaseCount('seller_plans', 0);
    $this->assertDatabaseCount('seller_plan_features', 0);
    $this->assertDatabaseCount('seller_plan_prices', 0);
});
