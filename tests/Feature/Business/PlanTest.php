<?php

use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\SellerEntitlement;
use App\Models\SellerSubscriptionInvoice;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows the active seller plan and only its owner billing history', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = User::factory()->create();
    $otherSeller = User::factory()->create();
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();
    $periodStart = now()->subDay();
    $periodEnd = now()->addMonth();

    $subscription = SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => '10.00',
        'commission_rate_snapshot' => '10.0000',
        'plan_version' => $plan->version,
        'current_period_start' => $periodStart,
        'current_period_end' => $periodEnd,
        'auto_renew' => false,
    ]);

    $seller->sellerProfile()->create([
        'store_name' => 'Plan Owner Store',
        'slug' => 'plan-owner-'.$seller->getKey(),
    ]);

    SellerSubscriptionInvoice::query()->create([
        'uuid' => (string) Str::uuid(),
        'number' => 'SUB-OWNER-INVOICE-001',
        'seller_plan_subscription_id' => $subscription->getKey(),
        'user_id' => $seller->getKey(),
        'currency_code' => 'USD',
        'amount' => '10.00',
        'tax_amount' => '0',
        'status' => 'paid',
        'period_start' => $periodStart,
        'period_end' => $periodEnd,
        'paid_at' => now(),
    ]);

    SellerEntitlement::query()->create([
        'user_id' => $seller->getKey(),
        'seller_plan_subscription_id' => $subscription->getKey(),
        'feature_key' => 'active_listings',
        'bool_value' => false,
        'limit_value' => 7,
        'is_unlimited' => false,
    ]);

    $otherSubscription = SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $otherSeller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => '10.00',
        'commission_rate_snapshot' => '10.0000',
        'plan_version' => $plan->version,
        'current_period_start' => $periodStart,
        'current_period_end' => $periodEnd,
        'auto_renew' => false,
    ]);

    $otherSeller->sellerProfile()->create([
        'store_name' => 'Other Plan Store',
        'slug' => 'other-plan-'.$otherSeller->getKey(),
    ]);

    SellerSubscriptionInvoice::query()->create([
        'uuid' => (string) Str::uuid(),
        'number' => 'SUB-OTHER-INVOICE-001',
        'seller_plan_subscription_id' => $otherSubscription->getKey(),
        'user_id' => $otherSeller->getKey(),
        'currency_code' => 'USD',
        'amount' => '10.00',
        'tax_amount' => '0',
        'status' => 'paid',
        'period_start' => $periodStart,
        'period_end' => $periodEnd,
        'paid_at' => now(),
    ]);

    $this->actingAs($seller)
        ->get(route('seller.plan'))
        ->assertOk()
        ->assertSeeText('Your seller plan')
        ->assertSeeText('Starter')
        ->assertSeeText('Active')
        ->assertSeeText('$10.00')
        ->assertSeeText('10.00%')
        ->assertSeeText('Auto-renewal off')
        ->assertSeeText('Active listings')
        ->assertSeeText('7')
        ->assertSeeText('Paid')
        ->assertSeeText('SUB-OWNER-INVOICE-001')
        ->assertDontSeeText('SUB-OTHER-INVOICE-001');
});

it('redirects sellers without an active plan to onboarding', function (): void {
    $seller = User::factory()->create();

    $this->actingAs($seller)
        ->get(route('seller.plan'))
        ->assertRedirect(route('seller.onboarding'));
});

it('shows the grace-period deadline and empty billing state for a seller in grace', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = User::factory()->create();
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();
    $graceEndsAt = now()->addDays(3);

    $seller->sellerPlanSubscriptions()->create([
        'uuid' => (string) Str::uuid(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'grace',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => '10.00',
        'commission_rate_snapshot' => '10.0000',
        'plan_version' => $plan->version,
        'current_period_start' => now()->subMonth(),
        'current_period_end' => now()->subDay(),
        'grace_ends_at' => $graceEndsAt,
        'auto_renew' => false,
    ]);

    $seller->sellerProfile()->create([
        'store_name' => 'Grace Period Store',
        'slug' => 'grace-period-'.$seller->getKey(),
    ]);

    $this->actingAs($seller)
        ->get(route('seller.plan'))
        ->assertOk()
        ->assertSeeText('Grace period')
        ->assertSeeText('Grace period ends')
        ->assertSeeText($graceEndsAt->format('M j, Y'))
        ->assertSeeText('No billing history yet');
});

it('requires authentication before showing the seller plan', function (): void {
    $this->get(route('seller.plan'))
        ->assertRedirect(route('login'));
});
