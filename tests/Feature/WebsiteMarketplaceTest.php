<?php

use App\Enums\HoldStatus;
use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Enums\SettingType;
use App\Enums\WalletAccountType;
use App\Enums\WalletTransactionStatus;
use App\Enums\WebsiteProjectFileVisibility;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Enums\WebsiteQuotationStatus;
use App\Enums\WebsiteServicePackageLicenseType;
use App\Enums\WebsiteServicePackageStatus;
use App\Livewire\Websites\Marketplace;
use App\Livewire\Websites\PackageShow;
use App\Livewire\Websites\RequestWebsite;
use App\Models\Admin;
use App\Models\Category;
use App\Models\CurrencySetting;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletLedgerEntry;
use App\Models\WalletTransaction;
use App\Models\WebsiteProject;
use App\Models\WebsiteServicePackage;
use App\Services\Marketplace\Checkout\OrderFundsLifecycleService;
use App\Services\Websites\WebsiteDeliverableService;
use App\Services\Websites\WebsitePurchaseService;
use App\Services\Websites\WebsiteQuotationPaymentService;
use App\Services\Websites\WebsiteQuotationService;
use App\Support\Marketplace\MoneyFormatter;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\Demo\WebsiteServicePackageSeeder;
use Database\Seeders\WebsiteServiceCategorySeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function configureWebsiteMarketplaceCheckout(): void
{
    $settings = [
        'payments.checkout_enabled' => [SettingType::Boolean, true],
        'payments.wallet_enabled' => [SettingType::Boolean, true],
        'orders.protection_enabled' => [SettingType::Boolean, true],
        'orders.protection_mechanism' => [SettingType::Select, 'internal_restricted'],
    ];

    foreach ($settings as $key => [$type, $value]) {
        $setting = Setting::query()->firstOrNew(['key' => $key]);
        $setting->forceFill([
            'value' => $type->serialize($value),
            'type' => $type,
            'group' => 'website_marketplace_test',
            'label' => $key,
            'is_public' => false,
            'is_sensitive' => true,
            'is_locked' => false,
            'default_value' => $type->serialize($value),
        ])->save();
    }

    CurrencySetting::query()->where('currency_code', 'USD')->firstOrFail()->forceFill([
        'enabled_for_checkout' => true,
        'enabled_for_refunds' => true,
        'enabled_for_seller_earnings' => true,
        'in_maintenance' => false,
    ])->save();
}

/**
 * @return array{User, Admin, Category}
 */
function createWebsiteMarketplaceFixture(): array
{
    app(CurrencySeeder::class)->run();
    configureWebsiteMarketplaceCheckout();
    MoneyFormatter::forget();

    $buyer = User::factory()->create(['email_verified_at' => now()]);
    $admin = Admin::query()->forceCreate([
        'name' => 'Website Admin',
        'email' => 'website-admin-'.Str::lower(Str::random(12)).'@example.test',
        'password' => Hash::make(Str::random(32)),
        'status' => 'active',
    ]);
    $category = createWebsiteMarketplaceCategory();

    return [$buyer, $admin, $category];
}

function createWebsiteMarketplaceCategory(string $serviceType = 'website_template', bool $active = true): Category
{
    return Category::query()->create([
        'slug' => 'website-category-'.Str::lower(Str::random(12)),
        'name' => 'Website templates',
        'service_type' => $serviceType,
        'media_type' => 'none',
        'is_active' => $active,
        'sort_order' => 1,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createWebsiteMarketplacePackage(Admin $admin, Category $category, array $overrides = []): WebsiteServicePackage
{
    return WebsiteServicePackage::query()->create(array_merge([
        'code' => 'TPL-'.Str::upper(Str::random(10)),
        'category_id' => $category->getKey(),
        'created_by_admin_id' => $admin->getKey(),
        'name' => 'Starter business website',
        'slug' => 'starter-business-'.Str::lower(Str::random(10)),
        'short_description' => 'A polished starter site for a small business.',
        'description' => 'A complete starter website package.',
        'website_type' => 'business',
        'media_type' => 'none',
        'price_minor' => 10000,
        'currency_code' => 'USD',
        'delivery_days' => 7,
        'technology_stack' => ['Laravel', 'Tailwind CSS'],
        'features' => ['Contact form', 'Responsive layout'],
        'pages' => ['Home', 'About', 'Contact'],
        'deliverables' => ['Source code'],
        'requirements' => ['Brand logo'],
        'responsive' => true,
        'source_code_included' => true,
        'revision_limit' => 2,
        'license_type' => WebsiteServicePackageLicenseType::MultiUse,
        'status' => WebsiteServicePackageStatus::Published,
        'is_featured' => false,
        'published_at' => now(),
    ], $overrides));
}

function fundWebsiteBuyerWallet(User $user, string $amount): WalletAccount
{
    $account = WalletAccount::query()->create([
        'owner_type' => $user->getMorphClass(),
        'owner_id' => $user->getKey(),
        'type' => WalletAccountType::UserAvailable->value,
        'currency_code' => 'USD',
        'status' => 'active',
        'allow_negative' => false,
        'ledger_balance' => $amount,
        'version' => 0,
    ]);
    $transaction = WalletTransaction::query()->forceCreate([
        'uuid' => (string) Str::uuid(),
        'type' => 'deposit',
        'status' => WalletTransactionStatus::Posted,
        'idempotency_key' => 'website-test-funding:'.Str::uuid(),
        'user_id' => $user->getKey(),
        'currency_code' => 'USD',
        'gross' => $amount,
        'fee' => '0',
        'net' => $amount,
        'description' => 'Website purchase test funding',
        'posted_at' => now(),
    ]);
    WalletLedgerEntry::query()->forceCreate([
        'wallet_transaction_id' => $transaction->getKey(),
        'wallet_account_id' => $account->getKey(),
        'currency_code' => 'USD',
        'debit' => '0',
        'credit' => $amount,
        'entry_type' => 'deposit',
        'posted_at' => now(),
        'created_at' => now(),
    ]);

    return $account;
}

it('redirects guests to sign in before showing the website marketplace', function (): void {
    $this->get(route('websites.index'))->assertRedirect(route('login'));
});

it('shows a useful empty state when no website packages are published', function (): void {
    [$buyer] = createWebsiteMarketplaceFixture();

    $this->withoutVite()
        ->actingAs($buyer)
        ->get(route('websites.index'))
        ->assertOk()
        ->assertSee('No website packages are listed yet');
});

it('shows only published packages in active website-template categories', function (): void {
    [$buyer, $admin, $category] = createWebsiteMarketplaceFixture();
    $visible = createWebsiteMarketplacePackage($admin, $category, [
        'name' => 'Published template',
        'description' => 'Description with <script>alert(1)</script> content.',
    ]);
    $draft = createWebsiteMarketplacePackage($admin, $category, [
        'name' => 'Draft template',
        'status' => WebsiteServicePackageStatus::Draft,
    ]);
    $inactiveCategory = createWebsiteMarketplaceCategory(active: false);
    createWebsiteMarketplacePackage($admin, $inactiveCategory, ['name' => 'Inactive category template']);
    $otherCategory = createWebsiteMarketplaceCategory(ServiceType::WebsiteService->value);
    createWebsiteMarketplacePackage($admin, $otherCategory, ['name' => 'Wrong category template']);

    $this->withoutVite()
        ->actingAs($buyer)
        ->get(route('websites.index'))
        ->assertOk()
        ->assertSee($visible->name)
        ->assertDontSee($draft->name)
        ->assertDontSee('Inactive category template')
        ->assertDontSee('Wrong category template');

    $this->get(route('websites.show', ['slug' => $visible->slug]))
        ->assertOk()
        ->assertSee('<script>')
        ->assertDontSee('Description with <script>', false);

    $this->get(route('websites.show', ['slug' => $draft->slug]))->assertNotFound();

    Livewire::test(Marketplace::class)
        ->set('sort', 'price desc; drop table website_service_packages')
        ->assertSet('sort', 'featured')
        ->assertSee($visible->name);
});

it('shows active website categories in filters before packages are published', function (): void {
    createWebsiteMarketplaceFixture();
    app(WebsiteServiceCategorySeeder::class)->run();

    Livewire::test(Marketplace::class)
        ->assertSee('Website services');
});

it('filters website packages by technology and price in the selected currency', function (): void {
    [, $admin, $category] = createWebsiteMarketplaceFixture();
    $matches = createWebsiteMarketplacePackage($admin, $category, ['name' => 'Laravel starter']);
    $doesNotMatch = createWebsiteMarketplacePackage($admin, $category, [
        'name' => 'Vue premium',
        'price_minor' => 30000,
        'technology_stack' => ['Vue'],
    ]);

    Livewire::test(Marketplace::class)
        ->set('category', $category->slug)
        ->set('tech', 'Laravel')
        ->set('min', '90')
        ->set('max', '110')
        ->assertSee($matches->name)
        ->assertDontSee($doesNotMatch->name);
});

it('charges the wallet into a hold and creates an exclusive project once', function (): void {
    [$buyer, $admin, $category] = createWebsiteMarketplaceFixture();
    $package = createWebsiteMarketplacePackage($admin, $category, [
        'license_type' => WebsiteServicePackageLicenseType::Exclusive,
    ]);
    $wallet = fundWebsiteBuyerWallet($buyer, '100.00000000');
    $idempotencyKey = (string) Str::uuid();
    $this->actingAs($buyer);

    $component = Livewire::test(PackageShow::class, ['slug' => $package->slug])
        ->set('purchaseKey', $idempotencyKey)
        ->call('purchase');

    $project = WebsiteProject::query()->where('user_id', $buyer->getKey())->firstOrFail();
    $order = Order::query()->where('buyer_id', $buyer->getKey())->firstOrFail();
    $component->assertHasNoErrors()
        ->assertRedirect(route('websites.project', ['reference' => $project->reference]));

    expect($project->kind)->toBe(WebsiteProjectKind::ReadyMade)
        ->and($project->status)->toBe(WebsiteProjectStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Paid)
        ->and($order->seller_id)->toBeNull()
        ->and($order->hold->status)->toBe(HoldStatus::Held)
        ->and($order->hold->amount)->toBe('100.00000000');

    $this->assertDatabaseHas('website_service_packages', [
        'id' => $package->getKey(),
        'status' => WebsiteServicePackageStatus::Unavailable->value,
        'purchases_count' => 1,
    ]);
    $this->assertDatabaseHas('website_project_events', [
        'website_project_id' => $project->getKey(),
        'type' => 'ready_made_purchased',
        'actor_type' => 'customer',
    ]);

    $retriedProject = app(WebsitePurchaseService::class)->purchase($buyer, $package->slug, $idempotencyKey);

    expect($retriedProject->getKey())->toBe($project->getKey())
        ->and(Order::query()->where('buyer_id', $buyer->getKey())->count())->toBe(1);

    $wallet->refresh();
    expect($wallet->ledger_balance)->toBe('0.00000000');
});

it('does not create an order or project when the wallet balance is insufficient', function (): void {
    [$buyer, $admin, $category] = createWebsiteMarketplaceFixture();
    $package = createWebsiteMarketplacePackage($admin, $category);
    $this->actingAs($buyer);

    Livewire::test(PackageShow::class, ['slug' => $package->slug])
        ->set('purchaseKey', (string) Str::uuid())
        ->call('purchase')
        ->assertHasErrors('purchase')
        ->assertSee('Your available wallet balance is not enough to pay for this order.');

    expect(Order::query()->where('buyer_id', $buyer->getKey())->count())->toBe(0)
        ->and(WebsiteProject::query()->where('user_id', $buyer->getKey())->count())->toBe(0);
});

it('hides another customer’s ready-made project', function (): void {
    app(CurrencySeeder::class)->run();
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $otherUser = User::factory()->create(['email_verified_at' => now()]);
    $project = WebsiteProject::query()->create([
        'reference' => 'WEB'.Str::upper(Str::random(13)),
        'kind' => WebsiteProjectKind::ReadyMade,
        'user_id' => $owner->getKey(),
        'name' => 'Private website project',
        'currency_code' => 'USD',
        'status' => WebsiteProjectStatus::Paid,
    ]);

    $this->withoutVite()
        ->actingAs($otherUser)
        ->get(route('websites.project', ['reference' => $project->reference]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('websites.project', ['reference' => $project->reference]))
        ->assertOk()
        ->assertSee('Private website project');
});

it('seeds an idempotent website category and a demo package with a real image', function (): void {
    [$buyer, $admin] = createWebsiteMarketplaceFixture();

    app(WebsiteServiceCategorySeeder::class)->run();
    $category = Category::query()->where('slug', 'website-services')->firstOrFail();
    expect($category->is_admin_fulfilled)->toBeTrue();

    $category->forceFill(['name' => 'Staff website projects'])->save();
    app(WebsiteServiceCategorySeeder::class)->run();
    expect($category->fresh()->name)->toBe('Staff website projects');

    app(WebsiteServicePackageSeeder::class)->run();
    app(WebsiteServicePackageSeeder::class)->run();
    $package = WebsiteServicePackage::query()->where('code', 'DEMO-BIZ-STARTER')->firstOrFail();

    expect($package->category_id)->toBe($category->getKey())
        ->and($package->created_by_admin_id)->toBe($admin->getKey())
        ->and($package->status)->toBe(WebsiteServicePackageStatus::Published)
        ->and($package->image)->toContain('images.unsplash.com')
        ->and(WebsiteServicePackage::query()->where('code', 'DEMO-BIZ-STARTER')->count())->toBe(1);
});

it('handles custom website requests, quotation payment, and private delivery end to end', function (): void {
    [$buyer, $admin] = createWebsiteMarketplaceFixture();
    app(WebsiteServiceCategorySeeder::class)->run();
    config()->set('websites.request.page_title', 'Request page title from config');
    config()->set('websites.request.hero.title', 'Request heading from config');

    $this->withoutVite()->actingAs($buyer)
        ->get(route('websites.request'))
        ->assertOk()
        ->assertSee('Request page title from config')
        ->assertSee('Request heading from config')
        ->assertSee('E-commerce Website')
        ->assertSee('Online Banking Platform')
        ->assertSee('Luxury Fashion / Clothing Website');

    $request = Livewire::test(RequestWebsite::class)
        ->set('name', 'Northstar Consulting')
        ->set('websiteType', 'online_banking')
        ->set('description', 'A professional website with service information and an enquiry form for new clients.')
        ->set('referenceUrls', "https://example.com\nhttps://www.example.org")
        ->set('budgetMin', '80')
        ->set('budgetMax', '70')
        ->call('submit')
        ->assertHasErrors('budgetMax')
        ->set('budgetMax', '200')
        ->call('submit')
        ->assertHasNoErrors();

    $project = WebsiteProject::query()->where('user_id', $buyer->getKey())->firstOrFail();
    expect($project->kind)->toBe(WebsiteProjectKind::Custom)
        ->and($project->status)->toBe(WebsiteProjectStatus::Submitted)
        ->and($project->website_type)->toBe('online_banking')
        ->and($project->reference_urls)->toBe(['https://example.com', 'https://www.example.org'])
        ->and($project->budget_min_minor)->toBe(8000)
        ->and($project->budget_max_minor)->toBe(20000);
    $request->assertRedirect(route('websites.project', ['reference' => $project->reference]));

    $admin->givePermissionTo(Permission::findOrCreate('website-projects.update', 'admin'));
    $admin->givePermissionTo(Permission::findOrCreate('website-quotations.send', 'admin'));
    $admin->givePermissionTo(Permission::findOrCreate('website-projects.deliver', 'admin'));
    $admin->givePermissionTo(Permission::findOrCreate('website-project-deliverables.upload', 'admin'));

    $quotation = app(WebsiteQuotationService::class)->send($admin, $project, [
        'scope' => 'Build the five-page business website described in the customer brief.',
        'deliverables' => "Responsive website source code\nSetup and launch guide",
        'development_price' => '125.50',
        'additional_price' => '5.00',
        'discount_price' => '0.50',
        'delivery_days' => 14,
        'revision_limit' => 2,
        'support_terms' => 'Two weeks of launch support.',
        'payment_terms' => 'Pay from your Greenland wallet to begin.',
        'customer_note' => 'We will confirm final page content during kickoff.',
    ]);

    expect($quotation->status)->toBe(WebsiteQuotationStatus::Sent)
        ->and($quotation->total_minor)->toBe(13000)
        ->and($project->fresh()->assigned_admin_id)->toBe($admin->getKey());

    fundWebsiteBuyerWallet($buyer, '200.00000000');
    $paidProject = app(WebsiteQuotationPaymentService::class)->pay($buyer, $project->reference);
    expect($paidProject->status)->toBe(WebsiteProjectStatus::Paid)
        ->and($paidProject->accepted_quotation_id)->toBe($quotation->getKey());

    $order = Order::query()->where('buyer_id', $buyer->getKey())->firstOrFail();
    expect($order->total)->toBe('130.00000000')
        ->and($order->hold->status)->toBe(HoldStatus::Held);
    expect(app(WebsiteQuotationPaymentService::class)->pay($buyer, $project->reference)->getKey())
        ->toBe($project->getKey());
    expect(Order::query()->where('buyer_id', $buyer->getKey())->count())->toBe(1);

    $path = 'website-projects/'.$project->reference.'/deliverables/site.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\nWebsite delivery\n");
    $deliverable = app(WebsiteDeliverableService::class)->deliver($admin, $paidProject, [
        'title' => 'Website launch package',
        'description' => 'Download the website package and setup guide.',
        'file' => $path,
    ]);

    expect($paidProject->fresh()->status)->toBe(WebsiteProjectStatus::CustomerReview)
        ->and($deliverable->files()->firstOrFail()->visibility)->toBe(WebsiteProjectFileVisibility::Customer);
    expect($order->fresh()->status)->toBe(OrderStatus::Delivered)
        ->and($order->items()->value('status'))->toBe('delivered');

    $this->get(route('websites.project.deliverable', ['reference' => $project->reference, 'file' => $deliverable->files()->firstOrFail()->getKey()]))
        ->assertOk()
        ->assertDownload('site.pdf');

    $completedOrder = app(OrderFundsLifecycleService::class)->complete($order, $buyer);
    expect($completedOrder->status)->toBe(OrderStatus::Completed)
        ->and($completedOrder->hold->status)->toBe(HoldStatus::Released);

    $otherBuyer = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($otherBuyer)
        ->get(route('websites.project.deliverable', ['reference' => $project->reference, 'file' => $deliverable->files()->firstOrFail()->getKey()]))
        ->assertNotFound();
});
