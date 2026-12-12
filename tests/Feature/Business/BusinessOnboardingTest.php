<?php

use App\Enums\WalletAccountType;
use App\Enums\WalletEntryKind;
use App\Exceptions\BusinessPlanPaymentException;
use App\Livewire\Business\Onboarding;
use App\Livewire\Business\Products;
use App\Livewire\Business\StoreSettings;
use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Models\KycLevel;
use App\Models\KycVerification;
use App\Models\Product;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\Business\BusinessPlanSubscriptionService;
use App\Services\Wallet\WalletLedgerPostingService;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\MarketplaceCategorySeeder;
use Database\Seeders\SellerPlanSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

function seedBusinessPlanCatalog(TestCase $test): void
{
    $test->seed(CurrencySeeder::class);
    $test->seed(SellerPlanSeeder::class);
    $test->seed(SettingSeeder::class);

    CurrencySetting::query()
        ->where('currency_code', 'USD')
        ->update(['enabled_for_checkout' => true, 'in_maintenance' => false]);
    Setting::query()->where('key', 'payments.wallet_enabled')->update(['value' => '1']);
    Setting::flush();
}

function fundBusinessWallet(User $user, string $amount): void
{
    DB::transaction(function () use ($user, $amount): void {
        $ledger = app(WalletLedgerPostingService::class);
        $wallet = $ledger->userAccount($user, WalletAccountType::UserAvailable, 'USD', create: true);
        $clearing = $ledger->systemAccount(WalletAccountType::ProviderClearing, 'USD');
        $clearing->forceFill(['allow_negative' => true])->save();

        $ledger->post(
            idempotencyKey: 'business-onboarding-test-fund:'.$user->getKey(),
            kind: WalletEntryKind::Deposit,
            currency: 'USD',
            gross: $amount,
            fee: '0',
            net: $amount,
            user: $user,
            reference: $user,
            description: 'Test wallet funding',
            lines: [
                ['account_id' => (int) $clearing->getKey(), 'debit' => $amount, 'credit' => '0'],
                ['account_id' => (int) $wallet->getKey(), 'debit' => '0', 'credit' => $amount],
            ],
        );
    });
}

function businessAvailableBalance(User $user): string
{
    return (string) WalletAccount::query()
        ->where('owner_type', $user->getMorphClass())
        ->where('owner_id', $user->getKey())
        ->where('type', WalletAccountType::UserAvailable->value)
        ->where('currency_code', 'USD')
        ->value('ledger_balance');
}

it('blocks plan purchases when wallet payments are disabled', function (): void {
    seedBusinessPlanCatalog($this);
    Setting::query()->where('key', 'payments.wallet_enabled')->update(['value' => '0']);
    Setting::flush();

    $user = User::factory()->create();
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();

    expect(fn () => app(BusinessPlanSubscriptionService::class)->purchase($user, (int) $price->getKey()))
        ->toThrow(BusinessPlanPaymentException::class, 'wallet is not available');

    $this->assertDatabaseCount('seller_plan_subscriptions', 0);
    $this->assertDatabaseCount('wallet_transactions', 0);
});

it('resets the plan selection when an unavailable currency is submitted', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    $this->actingAs($user);

    Livewire::test(Onboarding::class)
        ->call('beginPlans')
        ->call('choosePrice', (int) $price->getKey())
        ->set('currencyCode', 'EUR')
        ->assertSet('currencyCode', 'USD')
        ->assertSet('selectedPriceId', null)
        ->assertHasErrors('plan');
});

it('charges the selected plan, creates the store, and permits skipping preview verification', function (): void {
    seedBusinessPlanCatalog($this);
    Country::query()->create([
        'iso2' => 'ZZ',
        'name' => 'Seller Test Country',
        'is_active' => true,
        'allow_selling' => true,
    ]);
    $user = User::factory()->create();
    fundBusinessWallet($user, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();

    $this->actingAs($user);

    $component = Livewire::test(Onboarding::class)
        ->assertSet('step', 'intro')
        ->call('beginPlans')
        ->assertSet('step', 'plans')
        ->call('choosePrice', (int) $price->getKey())
        ->call('pay')
        ->assertHasNoErrors()
        ->assertSet('step', 'store')
        ->assertSeeText('Seller Test Country');

    $this->get(route('seller.dashboard'))
        ->assertRedirect(route('seller.onboarding'));

    $component
        ->set('store_name', 'North Star Digital')
        ->set('slug', 'north-star-digital')
        ->set('tagline', 'Digital goods made simple')
        ->set('bio', 'A digital store for trusted products.')
        ->set('country_code', 'ZZ')
        ->set('support_hours', 'Weekdays, 9am–5pm')
        ->set('announcement', 'New stock every week.')
        ->set('policies', 'Orders are delivered after payment is confirmed.')
        ->call('saveStore')
        ->assertHasNoErrors()
        ->assertSet('step', 'verify')
        ->call('skipVerification')
        ->assertRedirect(route('seller.dashboard'));

    $this->assertDatabaseHas('seller_plan_subscriptions', [
        'user_id' => $user->getKey(),
        'seller_plan_id' => $price->seller_plan_id,
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'amount' => '10.00000000',
        'auto_renew' => false,
    ]);
    $this->assertDatabaseHas('seller_subscription_invoices', [
        'user_id' => $user->getKey(),
        'amount' => '10.00000000',
        'status' => 'paid',
    ]);
    $this->assertDatabaseHas('seller_profiles', [
        'user_id' => $user->getKey(),
        'store_name' => 'North Star Digital',
        'slug' => 'north-star-digital',
        'status' => 'draft',
        'country_code' => 'ZZ',
        'support_hours' => 'Weekdays, 9am–5pm',
        'announcement' => 'New stock every week.',
    ]);
    $this->assertDatabaseHas('seller_entitlements', [
        'user_id' => $user->getKey(),
        'feature_key' => 'active_listings',
        'limit_value' => 10,
    ]);

    expect(businessAvailableBalance($user))->toBe('10.00000000')
        ->and($user->fresh()->is_seller)->toBeTrue()
        ->and(KycVerification::query()->where('user_id', $user->getKey())->exists())->toBeFalse();

    $this->get(route('seller.dashboard'))
        ->assertOk()
        ->assertSeeText('North Star Digital')
        ->assertSeeText('Identity verification required')
        ->assertSeeText('Available earnings')
        ->assertSeeText('Active listings')
        ->assertSeeText('Recent customer orders')
        ->assertSeeText('Business tools');
});

it('rejects payment and leaves the wallet unchanged when the balance is too low', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    fundBusinessWallet($user, '1.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();

    $this->actingAs($user);

    Livewire::test(Onboarding::class)
        ->call('beginPlans')
        ->call('choosePrice', (int) $price->getKey())
        ->call('pay')
        ->assertHasErrors('pay')
        ->assertSeeText('Your available wallet balance is not enough')
        ->assertSeeText('$1.00');

    $this->assertDatabaseCount('seller_plan_subscriptions', 0);
    $this->assertDatabaseCount('seller_subscription_invoices', 0);
    expect(businessAvailableBalance($user))->toBe('1.00000000');
});

it('redirects users without both a paid plan and a store to onboarding', function (): void {
    $user = User::factory()->create();
    $user->sellerProfile()->create([
        'store_name' => 'Unsubscribed Store',
        'slug' => 'unsubscribed-store',
    ]);

    $this->actingAs($user)
        ->get('/app/business')
        ->assertRedirect(route('seller.onboarding'));

    $this->get('/app/business/onboarding')
        ->assertOk()
        ->assertSeeText('Apply for a business account')
        ->assertSeeText('A storefront that is yours');
});

it('charges a yearly price in the selected billing interval', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    fundBusinessWallet($user, '150.00');
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = $plan->prices()->create([
        'billing_cycle' => 'yearly',
        'currency_code' => 'USD',
        'amount' => '100.00',
        'is_active' => true,
        'effective_from' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test(Onboarding::class)
        ->call('beginPlans')
        ->call('setBillingCycle', 'yearly')
        ->call('choosePrice', (int) $price->getKey())
        ->call('pay')
        ->assertHasNoErrors()
        ->assertSet('step', 'store');

    $this->assertDatabaseHas('seller_plan_subscriptions', [
        'user_id' => $user->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'billing_cycle' => 'yearly',
        'amount' => '100.00000000',
    ]);

    expect(businessAvailableBalance($user))->toBe('50.00000000');
});

it('rejects a store link that belongs to another account', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    $existingOwner = User::factory()->create();
    $existingOwner->sellerProfile()->create([
        'store_name' => 'Existing Store',
        'slug' => 'existing-store',
    ]);
    fundBusinessWallet($user, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();

    $this->actingAs($user);

    Livewire::test(Onboarding::class)
        ->call('beginPlans')
        ->call('choosePrice', (int) $price->getKey())
        ->call('pay')
        ->set('slug', 'existing-store')
        ->call('saveStore')
        ->assertHasErrors(['slug' => 'unique'])
        ->assertSet('step', 'store');

    $this->assertDatabaseMissing('seller_profiles', ['user_id' => $user->getKey()]);
});

it('requires authentication before showing business app pages', function (): void {
    $this->get('/app/business/onboarding')
        ->assertRedirect(route('login'));

    $this->get('/app/business')
        ->assertRedirect(route('login'));
});

it('lets a seller preview and update their own storefront from business settings', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create(['email_verified_at' => now()]);
    $otherOwner = User::factory()->create();
    $otherOwner->sellerProfile()->create([
        'store_name' => 'Reserved Store',
        'slug' => 'reserved-store',
    ]);
    fundBusinessWallet($user, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    app(BusinessPlanSubscriptionService::class)->purchase($user, (int) $price->getKey());
    $user->sellerProfile()->create([
        'store_name' => 'North Star Digital',
        'slug' => 'north-star-digital',
    ]);

    $this->actingAs($user)
        ->get(route('seller.profile.edit'))
        ->assertOk()
        ->assertSeeText('Your storefront')
        ->assertSeeText('North Star Digital')
        ->assertSee('href="'.route('seller.profile.edit').'"', false)
        ->assertSee('aria-current="page"', false);

    $this->get(route('seller.settings'))
        ->assertOk()
        ->assertSeeText('Your store profile');

    $settings = Livewire::test(StoreSettings::class)
        ->set('store_name', 'Should not be saved')
        ->set('slug', 'reserved-store')
        ->call('save')
        ->assertHasErrors(['slug' => 'unique']);

    $settings
        ->set('store_name', 'North Star Studio')
        ->set('slug', 'north-star-studio')
        ->set('tagline', 'Digital goods made simple')
        ->set('bio', 'A digital store for trusted products.')
        ->set('support_hours', 'Weekdays, 9am–5pm')
        ->set('announcement', 'New stock every week.')
        ->set('policies', 'Orders are delivered after payment is confirmed.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDontSeeText('Changes saved')
        ->assertDispatched('toast', type: 'success', message: 'Store profile saved.');

    $this->assertDatabaseHas('seller_profiles', [
        'user_id' => $user->getKey(),
        'store_name' => 'North Star Studio',
        'slug' => 'north-star-studio',
        'tagline' => 'Digital goods made simple',
        'bio' => 'A digital store for trusted products.',
        'support_hours' => 'Weekdays, 9am–5pm',
        'announcement' => 'New stock every week.',
    ]);
    $this->assertDatabaseHas('seller_profiles', [
        'user_id' => $otherOwner->getKey(),
        'store_name' => 'Reserved Store',
        'slug' => 'reserved-store',
    ]);

    $this->get(route('seller.profile.edit'))
        ->assertOk()
        ->assertSeeText('North Star Studio')
        ->assertSee('aria-current="page"', false);

    $this->get(route('store.show', ['slug' => 'north-star-studio']))
        ->assertOk()
        ->assertSeeText('North Star Studio')
        ->assertSeeText('Digital goods made simple')
        ->assertSeeText('Your storefront')
        ->assertSee(route('seller.settings'), false);
});

it('filters the seller product list and saves new listings as private drafts', function (): void {
    seedBusinessPlanCatalog($this);
    $this->seed(MarketplaceCategorySeeder::class);
    $seller = User::factory()->create(['email_verified_at' => now()]);
    $otherSeller = User::factory()->create();
    fundBusinessWallet($seller, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    app(BusinessPlanSubscriptionService::class)->purchase($seller, (int) $price->getKey());
    $seller->sellerProfile()->create([
        'store_name' => 'Product Shop',
        'slug' => 'product-shop',
    ]);
    $category = Category::query()
        ->where('is_active', true)
        ->where('requires_provider', false)
        ->where('is_admin_fulfilled', false)
        ->where('service_type', '!=', 'freelance')
        ->firstOrFail();
    $currency = Currency::query()->where('code', 'USD')->firstOrFail();

    foreach ([
        [$seller, 'Active studio template', 'active'],
        [$seller, 'Draft icon pack', 'draft'],
        [$otherSeller, 'Another seller listing', 'active'],
    ] as [$owner, $title, $status]) {
        Product::query()->forceCreate([
            'uuid' => (string) Str::uuid(),
            'seller_id' => $owner->getKey(),
            'category_id' => $category->getKey(),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(8)),
            'title' => $title,
            'summary' => 'A sample product description.',
            'media_type' => 'none',
            'fulfillment_mode' => 'manual',
            'min_quantity' => 1,
            'price' => '12.50',
            'currency_code' => $currency->code,
            'status' => $status,
        ]);
    }

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertOk()
        ->assertSeeText('Products and services')
        ->assertSeeText('Active studio template')
        ->assertSeeText('Draft icon pack')
        ->assertDontSeeText('Another seller listing');

    Livewire::actingAs($seller)
        ->test(Products::class)
        ->call('filterStatus', 'active')
        ->assertSeeText('Active studio template')
        ->assertDontSeeText('Draft icon pack')
        ->assertDontSeeText('Another seller listing')
        ->set('search', 'studio template')
        ->assertSeeText('Active studio template')
        ->assertDontSeeText('Draft icon pack')
        ->call('openCreate')
        ->set('newTitle', 'Premium icon collection')
        ->set('newSummary', 'A polished collection for your next project.')
        ->set('newCategoryId', (string) $category->getKey())
        ->set('newCurrencyCode', 'USD')
        ->set('newPrice', '12.345')
        ->call('saveProduct')
        ->assertHasErrors(['newPrice'])
        ->set('newPrice', '12.50')
        ->call('saveProduct')
        ->assertHasNoErrors()
        ->assertSeeText('Product saved as a draft.')
        ->assertSeeText('Premium icon collection');

    $this->assertDatabaseHas('products', [
        'seller_id' => $seller->getKey(),
        'category_id' => $category->getKey(),
        'title' => 'Premium icon collection',
        'summary' => 'A polished collection for your next project.',
        'price' => '12.50000000',
        'currency_code' => 'USD',
        'status' => 'draft',
    ]);
});

it('redirects sellers with an incomplete store profile from products to their store profile', function (): void {
    seedBusinessPlanCatalog($this);
    $seller = User::factory()->create(['email_verified_at' => now()]);
    fundBusinessWallet($seller, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    app(BusinessPlanSubscriptionService::class)->purchase($seller, (int) $price->getKey());
    $seller->sellerProfile()->create([
        'store_name' => '',
        'slug' => 'unfinished-store',
    ]);

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertRedirect(route('seller.profile.edit'));
});

it('skips the identity step when the user already has an unexpired approved verification', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    fundBusinessWallet($user, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    app(BusinessPlanSubscriptionService::class)->purchase($user, (int) $price->getKey());
    $user->sellerProfile()->create([
        'store_name' => 'Verified Store',
        'slug' => 'verified-store',
    ]);
    $level = KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
    ]);
    KycVerification::query()->create([
        'reference' => Str::upper(Str::random(24)),
        'user_id' => $user->getKey(),
        'kyc_level_id' => $level->getKey(),
        'subject_type' => 'business',
        'provider' => 'toden',
        'status' => 'approved',
        'expires_at' => now()->addYear(),
    ]);

    $this->actingAs($user)
        ->get(route('seller.onboarding'))
        ->assertRedirect(route('seller.dashboard'));
});

it('requires business verification even when personal identity is approved', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    fundBusinessWallet($user, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    app(BusinessPlanSubscriptionService::class)->purchase($user, (int) $price->getKey());
    $user->sellerProfile()->create([
        'store_name' => 'North Star Store',
        'slug' => 'north-star-store-'.$user->getKey(),
    ]);
    $level = KycLevel::query()->create([
        'level' => 1,
        'name' => 'Basic',
    ]);
    KycVerification::query()->create([
        'reference' => Str::upper(Str::random(24)),
        'user_id' => $user->getKey(),
        'kyc_level_id' => $level->getKey(),
        'subject_type' => 'individual',
        'provider' => 'manual',
        'status' => 'approved',
    ]);

    $this->actingAs($user);

    Livewire::test(Onboarding::class)
        ->assertSet('step', 'verify')
        ->assertSeeText('Start business verification')
        ->assertSee(route('merchant.kyc'), false);
});

it('does not show business verification to users before they purchase a seller plan', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Onboarding::class)
        ->set('step', 'verify')
        ->assertDontSeeText('Start business verification')
        ->assertDontSee(route('merchant.kyc'), false);
});

it('does not charge a second active plan for the same user', function (): void {
    seedBusinessPlanCatalog($this);
    $user = User::factory()->create();
    fundBusinessWallet($user, '20.00');
    $price = SellerPlanPrice::query()->where('billing_cycle', 'monthly')->firstOrFail();
    $subscriptions = app(BusinessPlanSubscriptionService::class);

    $subscriptions->purchase($user, (int) $price->getKey());

    expect(fn () => $subscriptions->purchase($user, (int) $price->getKey()))
        ->toThrow(BusinessPlanPaymentException::class, 'You already have an active business plan.');

    expect(businessAvailableBalance($user))->toBe('10.00000000')
        ->and(SellerPlanSubscription::query()->where('user_id', $user->getKey())->count())->toBe(1);
});
