<?php

use App\Livewire\Business\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerEntitlement;
use App\Models\SellerPlan;
use App\Models\SellerPlanPrice;
use App\Models\SellerPlanSubscription;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\SellerPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function createBusinessProductFormSeller(int $activeListingLimit = 5): User
{
    $seller = User::factory()->create(['email_verified_at' => now()]);
    $plan = SellerPlan::query()->where('slug', 'starter')->firstOrFail();
    $price = SellerPlanPrice::query()
        ->where('seller_plan_id', $plan->getKey())
        ->where('billing_cycle', 'monthly')
        ->where('currency_code', 'USD')
        ->firstOrFail();
    $subscription = SellerPlanSubscription::query()->create([
        'uuid' => (string) Str::uuid(),
        'user_id' => $seller->getKey(),
        'seller_plan_id' => $plan->getKey(),
        'seller_plan_price_id' => $price->getKey(),
        'status' => 'active',
        'billing_cycle' => 'monthly',
        'currency_code' => 'USD',
        'amount' => $price->amount,
        'commission_rate_snapshot' => $plan->commission_rate,
        'plan_version' => $plan->version,
    ]);

    $profile = $seller->sellerProfile()->create([
        'store_name' => 'Product Form Store',
        'slug' => 'product-form-'.$seller->getKey(),
    ]);
    $profile->forceFill(['status' => 'active'])->save();

    SellerEntitlement::query()->create([
        'user_id' => $seller->getKey(),
        'seller_plan_subscription_id' => $subscription->getKey(),
        'feature_key' => 'active_listings',
        'limit_value' => $activeListingLimit,
        'is_unlimited' => false,
        'expires_at' => now()->addMonth(),
    ]);

    return $seller;
}

function createBusinessProductFormCategory(bool $requiresKyc = false): Category
{
    return Category::query()->create([
        'slug' => 'product-form-category-'.Str::lower(Str::random(8)),
        'name' => 'Product Form Category',
        'service_type' => 'digital_product',
        'is_active' => true,
        'requires_seller_kyc' => $requiresKyc,
        'requires_provider' => false,
        'is_admin_fulfilled' => false,
    ]);
}

function createBusinessProductFormProduct(User $seller, Category $category, string $status = 'pending_review'): Product
{
    $product = new Product([
        'category_id' => $category->getKey(),
        'slug' => 'product-form-listing-'.Str::lower(Str::random(8)),
        'title' => 'Existing listing',
        'price' => '10.00',
        'currency_code' => 'USD',
        'fulfillment_mode' => 'manual',
        'min_quantity' => 1,
        'media_type' => 'none',
    ]);
    $product->forceFill([
        'uuid' => (string) Str::uuid(),
        'seller_id' => $seller->getKey(),
        'status' => $status,
        'published_at' => $status === 'active' ? now() : null,
    ])->save();

    return $product;
}

it('submits a complete marketplace listing with required category details for review', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);
    Storage::fake('public');

    $seller = createBusinessProductFormSeller();
    $category = createBusinessProductFormCategory();
    $attribute = $category->categoryAttributes()->create([
        'key' => 'format',
        'label' => 'Product format',
        'input_type' => 'select',
        'options' => ['ebook' => 'E-book', 'template' => 'Template'],
        'is_required' => true,
        'is_visible_to_buyer' => true,
    ]);
    $image = UploadedFile::fake()->image('listing.png', 800, 600);

    Livewire::actingAs($seller)
        ->test(ProductForm::class)
        ->set('title', 'Accessible design guide')
        ->set('summary', 'A practical digital guide')
        ->set('description', 'A detailed product description.')
        ->set('categoryId', (string) $category->getKey())
        ->set('attributeValues.'.$attribute->getKey(), 'ebook')
        ->set('price', '12.50')
        ->set('compareAtPrice', '15.00')
        ->set('minQuantity', '2')
        ->set('maxQuantity', '4')
        ->set('stockQuantity', '0')
        ->set('platform', 'Greenland')
        ->set('deliveryEstimate', 'Within 2 hours')
        ->set('terms', 'Digital delivery after payment.')
        ->set('imageAlt', 'A guide cover')
        ->set('image', $image)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    $product = Product::query()->where('seller_id', $seller->getKey())->firstOrFail();

    expect($product->title)->toBe('Accessible design guide')
        ->and($product->status)->toBe('pending_review')
        ->and($product->published_at)->toBeNull()
        ->and((int) $product->min_quantity)->toBe(2)
        ->and((int) $product->max_quantity)->toBe(4)
        ->and((int) $product->stock_quantity)->toBe(0)
        ->and($product->compare_at_price)->toBe('15.00000000')
        ->and($product->attributeValues()->value('value'))->toBe('ebook');

    Storage::disk('public')->assertExists($product->image);
});

it('requires required category attributes before a listing can be submitted', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessProductFormSeller();
    $category = createBusinessProductFormCategory();
    $attribute = $category->categoryAttributes()->create([
        'key' => 'format',
        'label' => 'Product format',
        'input_type' => 'select',
        'options' => ['ebook' => 'E-book', 'template' => 'Template'],
        'is_required' => true,
        'is_visible_to_buyer' => true,
    ]);

    Livewire::actingAs($seller)
        ->test(ProductForm::class)
        ->set('title', 'Digital guide')
        ->set('categoryId', (string) $category->getKey())
        ->set('price', '5.00')
        ->call('save')
        ->assertHasErrors(['attributeValues.'.$attribute->getKey() => 'required']);

    $this->assertDatabaseCount('products', 0);
});

it('blocks categories that require business verification until it is approved', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessProductFormSeller();
    $category = createBusinessProductFormCategory(requiresKyc: true);

    Livewire::actingAs($seller)
        ->test(ProductForm::class)
        ->set('title', 'Verified seller product')
        ->set('categoryId', (string) $category->getKey())
        ->set('price', '5.00')
        ->call('save')
        ->assertHasErrors(['categoryId' => 'Complete business identity verification before submitting this listing.']);

    $this->assertDatabaseCount('products', 0);
});

it('enforces the active listing allowance and sends edited products back for review', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessProductFormSeller(activeListingLimit: 1);
    $category = createBusinessProductFormCategory();
    $existingProduct = createBusinessProductFormProduct($seller, $category, status: 'active');

    Livewire::actingAs($seller)
        ->test(ProductForm::class)
        ->set('title', 'A second listing')
        ->set('categoryId', (string) $category->getKey())
        ->set('price', '5.00')
        ->call('save')
        ->assertHasErrors('capacity');

    $this->assertDatabaseCount('products', 1);

    Livewire::actingAs($seller)
        ->test(ProductForm::class, ['product' => $existingProduct])
        ->assertSeeText('Edit your listing')
        ->set('title', 'Updated listing details')
        ->set('categoryId', (string) $category->getKey())
        ->set('price', '11.00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    expect($existingProduct->fresh()->title)->toBe('Updated listing details')
        ->and($existingProduct->fresh()->status)->toBe('pending_review')
        ->and($existingProduct->fresh()->published_at)->toBeNull();
});

it('creates and edits marketplace product options with their own price and stock', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessProductFormSeller();
    $category = createBusinessProductFormCategory();

    Livewire::actingAs($seller)
        ->test(ProductForm::class)
        ->set('title', 'Subscription bundle')
        ->set('categoryId', (string) $category->getKey())
        ->set('price', '5.00')
        ->set('stockQuantity', '20')
        ->set('variants', [
            ['id' => null, 'name' => 'One month', 'price' => '5.00', 'stock_quantity' => '8', 'sku' => 'SUB-1'],
            ['id' => null, 'name' => 'Three months', 'price' => '12.00', 'stock_quantity' => '4', 'sku' => 'SUB-3'],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    $product = Product::query()->where('seller_id', $seller->getKey())->firstOrFail();
    $variants = $product->variants()->get();
    $firstVariant = $variants->firstOrFail();
    $secondVariant = $variants->last();

    expect($product->stock_quantity)->toBeNull()
        ->and($firstVariant->name)->toBe('One month')
        ->and($firstVariant->price)->toBe('5.00000000')
        ->and((int) $firstVariant->stock_quantity)->toBe(8)
        ->and($firstVariant->sku)->toBe('SUB-1')
        ->and($secondVariant->name)->toBe('Three months')
        ->and((int) $secondVariant->stock_quantity)->toBe(4);

    Livewire::actingAs($seller)
        ->test(ProductForm::class, ['product' => $product])
        ->assertSet('variants.0.name', 'One month')
        ->set('variants.0.price', '6.00')
        ->call('removeVariant', 1)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    expect($product->variants()->count())->toBe(1)
        ->and($product->variants()->firstOrFail()->getKey())->toBe($firstVariant->getKey())
        ->and($product->variants()->firstOrFail()->price)->toBe('6.00000000')
        ->and($product->variants()->firstOrFail()->sku)->toBe('SUB-1');
});

it('renders the create and edit listing pages for the owning seller', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $seller = createBusinessProductFormSeller();
    $product = createBusinessProductFormProduct($seller, createBusinessProductFormCategory());

    $this->actingAs($seller)
        ->get(route('seller.products.create'))
        ->assertOk()
        ->assertSeeText('Product options');

    $this->actingAs($seller)
        ->get(route('seller.products.edit', ['product' => $product->getKey()]))
        ->assertOk()
        ->assertSeeText('Edit your listing')
        ->assertSeeText('Product options');
});

it('hides another seller’s product from the edit page', function (): void {
    $this->seed([CurrencySeeder::class, SellerPlanSeeder::class]);

    $owner = createBusinessProductFormSeller();
    $otherSeller = createBusinessProductFormSeller();
    $product = createBusinessProductFormProduct($owner, createBusinessProductFormCategory());

    $this->actingAs($otherSeller)
        ->get(route('seller.products.edit', ['product' => $product->getKey()]))
        ->assertNotFound();
});
