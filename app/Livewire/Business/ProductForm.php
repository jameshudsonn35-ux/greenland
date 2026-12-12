<?php

namespace App\Livewire\Business;

use App\Enums\KycSubjectType;
use App\Enums\SellerFeatureKey;
use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Marketplace\MarketplaceMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

#[Layout('layouts.app', ['title' => 'Product listing'])]
class ProductForm extends Component
{
    use WithFileUploads;

    public ?int $productId = null;

    public string $title = '';

    public string $summary = '';

    public string $description = '';

    public string $categoryId = '';

    public string $price = '';

    public ?string $compareAtPrice = null;

    public string $currencyCode = '';

    public string $platform = '';

    public string $deliveryEstimate = '';

    public string $minQuantity = '1';

    public ?string $maxQuantity = null;

    public ?string $stockQuantity = null;

    public string $terms = '';

    public string $imageAlt = '';

    public mixed $image = null;

    public bool $removeImage = false;

    /**
     * @var list<array{id: int|null, name: string, price: string, stock_quantity: string|null, sku: string}>
     */
    public array $variants = [];

    /** @var array<int|string, string|null> */
    public array $attributeValues = [];

    public function mount(?Product $product = null): void
    {
        $user = $this->currentSeller();
        $this->setDefaultCurrency();

        if (! $product instanceof Product) {
            return;
        }

        $product = Product::query()
            ->where('seller_id', $user->getKey())
            ->with(['attributeValues.attributeDefinition', 'variants'])
            ->findOrFail($product->getKey());

        $this->productId = (int) $product->getKey();
        $this->title = (string) $product->title;
        $this->summary = (string) ($product->summary ?? '');
        $this->description = (string) ($product->description ?? '');
        $this->categoryId = (string) $product->category_id;
        $this->price = (string) $product->price;
        $this->compareAtPrice = (string) ($product->compare_at_price ?? '');
        $this->currencyCode = (string) $product->currency_code;
        $this->platform = (string) ($product->platform ?? '');
        $this->deliveryEstimate = (string) ($product->delivery_estimate ?? '');
        $this->minQuantity = (string) $product->min_quantity;
        $this->maxQuantity = (string) ($product->max_quantity ?? '');
        $this->stockQuantity = (string) ($product->stock_quantity ?? '');
        $this->terms = (string) ($product->terms ?? '');
        $this->imageAlt = (string) ($product->image_alt ?? '');
        $this->attributeValues = $product->attributeValues
            ->mapWithKeys(fn ($value): array => [
                (int) $value->category_attribute_id => (string) ($value->value ?? ''),
            ])
            ->all();
        $this->variants = $product->variants
            ->map(fn (ProductVariant $variant): array => [
                'id' => (int) $variant->getKey(),
                'name' => (string) $variant->name,
                'price' => (string) $variant->price,
                'stock_quantity' => $variant->stock_quantity === null ? null : (string) $variant->stock_quantity,
                'sku' => (string) ($variant->sku ?? ''),
            ])
            ->all();
    }

    public function updatedCategoryId(): void
    {
        $this->resetValidation('attributeValues');
        $category = $this->availableCategories()->with('categoryAttributes')->find((int) $this->categoryId);

        $this->attributeValues = $category?->categoryAttributes
            ->mapWithKeys(fn ($attribute): array => [(int) $attribute->getKey() => ''])
            ->all() ?? [];
    }

    public function updatedImage(): void
    {
        $this->removeImage = false;
        $this->resetValidation('image');
    }

    public function addVariant(): void
    {
        $this->variants[] = [
            'id' => null,
            'name' => '',
            'price' => '',
            'stock_quantity' => null,
            'sku' => '',
        ];
    }

    public function removeVariant(int $index): void
    {
        if (! array_key_exists($index, $this->variants)) {
            return;
        }

        unset($this->variants[$index]);
        $this->variants = array_values($this->variants);
        $this->resetValidation('variants');
    }

    public function save(): void
    {
        $user = $this->currentSeller();
        $product = $this->productForSeller($user);
        $category = $this->availableCategories()
            ->with('categoryAttributes')
            ->find((int) $this->categoryId);

        if (! $category instanceof Category) {
            $this->addError('categoryId', __('Choose an available category.'));

            return;
        }

        if ($category->requires_seller_kyc && ! $user->hasCurrentKycVerification(KycSubjectType::Business)) {
            $this->addError('categoryId', __('Complete business identity verification before submitting this listing.'));

            return;
        }

        if (! $this->hasListingCapacity($user, $product)) {
            $this->addError('capacity', __('Your plan’s active listing limit has been reached. Upgrade your plan or remove an active listing to continue.'));

            return;
        }

        $this->title = trim($this->title);
        $this->summary = trim($this->summary);
        $this->description = trim($this->description);
        $this->compareAtPrice = blank($this->compareAtPrice) ? null : trim($this->compareAtPrice);
        $this->platform = trim($this->platform);
        $this->deliveryEstimate = trim($this->deliveryEstimate);
        $this->maxQuantity = blank($this->maxQuantity) ? null : trim($this->maxQuantity);
        $this->stockQuantity = blank($this->stockQuantity) ? null : trim($this->stockQuantity);
        $this->terms = trim($this->terms);
        $this->imageAlt = trim($this->imageAlt);
        $this->variants = array_values($this->variants);

        foreach ($this->variants as $index => $variant) {
            if (! is_array($variant)) {
                $this->addError('variants', __('Refresh the product options and try again.'));

                return;
            }

            $this->variants[$index]['name'] = trim((string) ($variant['name'] ?? ''));
            $this->variants[$index]['price'] = trim((string) ($variant['price'] ?? ''));
            $this->variants[$index]['stock_quantity'] = blank($variant['stock_quantity'] ?? null)
                ? null
                : trim((string) $variant['stock_quantity']);
            $this->variants[$index]['sku'] = trim((string) ($variant['sku'] ?? ''));
        }

        $attributeIds = $category->categoryAttributes->modelKeys();
        $providedAttributeIds = array_map('intval', array_keys($this->attributeValues));

        if (array_diff($providedAttributeIds, $attributeIds) !== []) {
            $this->addError('attributeValues', __('Refresh the category details and try again.'));

            return;
        }

        foreach ($category->categoryAttributes as $attribute) {
            $id = (int) $attribute->getKey();

            if (! $attribute->is_required && blank($this->attributeValues[$id] ?? null)) {
                $this->attributeValues[$id] = null;
            }
        }

        $excludedTypes = $this->excludedServiceTypes();
        $existingVariantIds = $product?->variants()->pluck('id')->map(static fn ($id): int => (int) $id)->all() ?? [];
        $countryCodes = Country::query()
            ->where('is_active', true)
            ->where('allow_selling', true)
            ->pluck('iso2')
            ->map(static fn (string $code): string => strtoupper($code))
            ->all();
        $rules = [
            'title' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'categoryId' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function (QueryBuilder $query) use ($excludedTypes): void {
                    $query->where('is_active', true)
                        ->where('requires_provider', false)
                        ->where('is_admin_fulfilled', false);

                    if ($excludedTypes !== []) {
                        $query->whereNotIn('service_type', $excludedTypes);
                    }
                }),
            ],
            'price' => ['required', 'numeric', 'gt:0', 'regex:/\A\d{1,16}(?:\.\d{1,8})?\z/'],
            'compareAtPrice' => ['nullable', 'numeric', 'gt:price', 'regex:/\A\d{1,16}(?:\.\d{1,8})?\z/'],
            'currencyCode' => ['required', 'string', Rule::exists('currencies', 'code')->where('is_active', true)],
            'platform' => ['nullable', 'string', 'max:60'],
            'deliveryEstimate' => ['nullable', 'string', 'max:60'],
            'minQuantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'maxQuantity' => ['nullable', 'integer', 'gte:minQuantity', 'max:1000000000'],
            'stockQuantity' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'imageAlt' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'attributeValues' => ['array'],
            'variants' => ['array'],
        ];
        $messages = [
            'categoryId.exists' => __('Choose an available category.'),
            'price.regex' => __('Enter a price with up to 8 decimal places.'),
            'compareAtPrice.gt' => __('The original price must be greater than your selling price.'),
            'currencyCode.exists' => __('Choose an available currency.'),
            'image.mimes' => __('Use a JPG, PNG, or WebP image.'),
        ];
        $attributeLabels = [];

        foreach ($category->categoryAttributes as $attribute) {
            $key = 'attributeValues.'.$attribute->getKey();
            $valueRules = $attribute->is_required ? ['required', 'string'] : ['nullable', 'string'];

            switch ($attribute->input_type) {
                case 'number':
                    $valueRules[] = 'numeric';
                    $valueRules[] = 'min:0';
                    break;
                case 'select':
                    $valueRules[] = Rule::in(array_map('strval', array_keys($attribute->options ?? [])));
                    break;
                case 'boolean':
                    $valueRules[] = Rule::in(['0', '1']);
                    break;
                case 'country':
                    $valueRules[] = Rule::in($countryCodes);
                    break;
                case 'url':
                    $valueRules[] = 'url';
                    $valueRules[] = 'max:2048';
                    break;
                default:
                    $valueRules[] = 'max:255';
                    break;
            }

            $rules[$key] = $valueRules;
            $attributeLabels[$key] = $attribute->label;
        }

        foreach ($this->variants as $index => $variant) {
            $variantPrefix = 'variants.'.$index;
            $rules[$variantPrefix.'.id'] = ['nullable', 'integer', Rule::in($existingVariantIds)];
            $rules[$variantPrefix.'.name'] = ['required', 'string', 'max:120'];
            $rules[$variantPrefix.'.price'] = ['required', 'numeric', 'gt:0', 'regex:/\A\d{1,16}(?:\.\d{1,8})?\z/'];
            $rules[$variantPrefix.'.stock_quantity'] = ['nullable', 'integer', 'min:0', 'max:1000000000'];
            $skuRules = ['nullable', 'string', 'max:80'];

            if (filled($variant['sku'] ?? null)) {
                $uniqueSku = Rule::unique('product_variants', 'sku');

                if (isset($variant['id'])) {
                    $uniqueSku->ignore((int) $variant['id']);
                }

                $skuRules[] = $uniqueSku;
            }

            $rules[$variantPrefix.'.sku'] = $skuRules;
            $attributeLabels[$variantPrefix.'.name'] = __('Option name');
            $attributeLabels[$variantPrefix.'.price'] = __('Option price');
            $attributeLabels[$variantPrefix.'.stock_quantity'] = __('Option quantity');
            $attributeLabels[$variantPrefix.'.sku'] = __('SKU');
        }

        $validated = $this->validate($rules, $messages, $attributeLabels);
        $currency = Currency::query()
            ->where('code', $validated['currencyCode'])
            ->where('is_active', true)
            ->firstOrFail();

        if ($this->hasExcessPricePrecision($validated['price'], (int) $currency->decimal_places)
            || (! empty($validated['compareAtPrice'] ?? null) && $this->hasExcessPricePrecision($validated['compareAtPrice'], (int) $currency->decimal_places))) {
            $this->addError('price', __('Use at most :n decimal places for :c.', [
                'n' => $currency->decimal_places,
                'c' => $currency->code,
            ]));

            return;
        }

        foreach ($validated['variants'] ?? [] as $index => $variant) {
            if ($this->hasExcessPricePrecision($variant['price'], (int) $currency->decimal_places)) {
                $this->addError('variants.'.$index.'.price', __('Use at most :n decimal places for :c.', [
                    'n' => $currency->decimal_places,
                    'c' => $currency->code,
                ]));

                return;
            }
        }

        $oldImage = $product?->image;
        $updatedProductId = DB::transaction(function () use ($user, $validated, $currency): ?int {
            $lockedSeller = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $lockedProduct = $this->productForSeller($lockedSeller, lock: true);

            if (! $this->hasListingCapacity($lockedSeller, $lockedProduct)) {
                return null;
            }

            $lockedCategory = $this->availableCategories()
                ->with('categoryAttributes')
                ->lockForUpdate()
                ->findOrFail((int) $validated['categoryId']);

            if ($lockedCategory->requires_seller_kyc
                && ! $lockedSeller->hasCurrentKycVerification(KycSubjectType::Business)) {
                return null;
            }

            $imagePath = $lockedProduct?->image;
            $mediaType = (string) ($lockedProduct?->media_type ?? 'none');

            if ($this->image !== null) {
                $imagePath = $this->image->storePublicly(
                    'marketplace/products/'.$lockedSeller->getKey(),
                    (string) config('marketplace.disk', 'public'),
                );

                if (! is_string($imagePath) || $imagePath === '') {
                    throw new RuntimeException('The product image could not be stored.');
                }

                $mediaType = 'image';
            } elseif ($this->removeImage) {
                $imagePath = null;
                $mediaType = 'none';
            }

            $lockedProduct ??= new Product;

            if (! $lockedProduct->exists) {
                $baseSlug = Str::limit(Str::slug($validated['title']) ?: 'product', 100, '');
                $lockedProduct->forceFill([
                    'uuid' => (string) Str::uuid(),
                    'seller_id' => $lockedSeller->getKey(),
                    'slug' => $baseSlug.'-'.Str::lower(Str::random(8)),
                ]);
            }

            $lockedProduct->fill([
                'category_id' => (int) $lockedCategory->getKey(),
                'title' => $validated['title'],
                'summary' => $validated['summary'] ?: null,
                'description' => $validated['description'] ?: null,
                'platform' => $validated['platform'] ?: null,
                'delivery_estimate' => $validated['deliveryEstimate'] ?: null,
                'fulfillment_mode' => 'manual',
                'min_quantity' => (int) $validated['minQuantity'],
                'max_quantity' => ($validated['maxQuantity'] ?? null) === null ? null : (int) $validated['maxQuantity'],
                'price' => $validated['price'],
                'compare_at_price' => $validated['compareAtPrice'] ?? null,
                'currency_code' => $currency->code,
                'stock_quantity' => ($validated['variants'] ?? []) !== []
                    ? null
                    : (($validated['stockQuantity'] ?? null) === null ? null : (int) $validated['stockQuantity']),
                'terms' => $validated['terms'] ?: null,
                'media_type' => $mediaType,
                'image' => $imagePath,
                'image_alt' => $imagePath === null ? null : ($validated['imageAlt'] ?: $validated['title']),
            ]);
            $lockedProduct->forceFill([
                'status' => 'pending_review',
                'published_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_reason' => null,
            ])->save();

            $lockedProduct->attributeValues()->delete();

            foreach ($lockedCategory->categoryAttributes as $attribute) {
                $value = trim((string) ($validated['attributeValues'][$attribute->getKey()] ?? ''));

                if ($value !== '') {
                    $lockedProduct->attributeValues()->create([
                        'category_attribute_id' => $attribute->getKey(),
                        'value' => $value,
                    ]);
                }
            }

            $this->syncVariants($lockedProduct, $validated['variants'] ?? []);

            return (int) $lockedProduct->getKey();
        });

        if ($updatedProductId === null) {
            $this->addError('capacity', __('Your plan or category requirements changed. Review them and try again.'));

            return;
        }

        if (filled($oldImage) && ($this->image !== null || $this->removeImage) && $oldImage !== $this->productForSeller($user)?->image) {
            $this->deleteStoredImage((string) $oldImage);
        }

        session()->flash('status', __('Your listing was submitted for review. It will appear in your store after approval.'));
        $this->redirectRoute('seller.products.index', navigate: true);
    }

    public function render(): View
    {
        $user = $this->currentSeller();
        $product = $this->productForSeller($user);
        $category = $this->availableCategories()
            ->with('categoryAttributes')
            ->find((int) $this->categoryId);
        $entitlement = $user->sellerFeature(SellerFeatureKey::ActiveListings);
        $listingLimit = $entitlement?->is_unlimited ? null : max(0, (int) ($entitlement?->limit_value ?? 0));
        $usedListings = Product::query()
            ->where('seller_id', $user->getKey())
            ->whereIn('status', ['active', 'pending_review'])
            ->count();
        $isCountedProduct = $product !== null && in_array($product->status, ['active', 'pending_review'], true);
        $canSubmit = $listingLimit === null || $usedListings - (int) $isCountedProduct < $listingLimit;
        $categoryNeedsKyc = (bool) ($category?->requires_seller_kyc ?? false);

        return view('livewire.business.product-form', [
            'categories' => $this->availableCategories()->orderBy('name')->get(['id', 'name']),
            'categoryAttributes' => $category?->categoryAttributes ?? collect(),
            'currencies' => Currency::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get(['code', 'name', 'symbol', 'decimal_places']),
            'countries' => Country::query()
                ->where('is_active', true)
                ->where('allow_selling', true)
                ->orderBy('name')
                ->get(['iso2', 'name']),
            'product' => $product,
            'existingImageUrl' => $product?->image
                ? MarketplaceMedia::url($product->image)
                : null,
            'listingLimit' => $listingLimit,
            'usedListings' => $usedListings,
            'canSubmit' => $canSubmit,
            'categoryNeedsKyc' => $categoryNeedsKyc,
            'businessKycApproved' => $user->hasCurrentKycVerification(KycSubjectType::Business),
        ]);
    }

    /** @return Builder<Category> */
    private function availableCategories(): Builder
    {
        $excludedTypes = $this->excludedServiceTypes();

        return Category::query()
            ->where('is_active', true)
            ->where('requires_provider', false)
            ->where('is_admin_fulfilled', false)
            ->when($excludedTypes !== [], fn (Builder $categories): Builder => $categories->whereNotIn('service_type', $excludedTypes));
    }

    /** @return list<string> */
    private function excludedServiceTypes(): array
    {
        return array_values(array_filter((array) setting('catalog.excluded_service_types', ['freelance']), 'is_string'));
    }

    private function productForSeller(User $user, bool $lock = false): ?Product
    {
        if ($this->productId === null) {
            return null;
        }

        $query = Product::query()
            ->where('seller_id', $user->getKey())
            ->whereKey($this->productId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function hasListingCapacity(User $user, ?Product $product): bool
    {
        $entitlement = $user->sellerFeature(SellerFeatureKey::ActiveListings);

        if ($entitlement === null) {
            return false;
        }

        if ($entitlement->is_unlimited) {
            return true;
        }

        $query = Product::query()
            ->where('seller_id', $user->getKey())
            ->whereIn('status', ['active', 'pending_review']);

        if ($product !== null && in_array($product->status, ['active', 'pending_review'], true)) {
            $query->whereKeyNot($product->getKey());
        }

        return $query->count() < (int) ($entitlement->limit_value ?? 0);
    }

    private function hasExcessPricePrecision(string $price, int $decimalPlaces): bool
    {
        $decimalPosition = strpos($price, '.');
        $scale = $decimalPosition === false
            ? 0
            : strlen(rtrim(substr($price, $decimalPosition + 1), '0'));

        return $scale > $decimalPlaces;
    }

    /**
     * @param  list<array{id?: int|null, name: string, price: string, stock_quantity?: string|null, sku?: string}>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $existingVariants = $product->variants()->get()->keyBy(fn (ProductVariant $variant): int => (int) $variant->getKey());
        $savedIds = [];

        foreach ($variants as $sortOrder => $values) {
            $id = isset($values['id']) ? (int) $values['id'] : null;
            $variant = $id === null ? null : $existingVariants->get($id);

            if ($id !== null && ! $variant instanceof ProductVariant) {
                abort(404);
            }

            $variant ??= new ProductVariant;
            $variant->fill([
                'name' => $values['name'],
                'sku' => filled($values['sku'] ?? null) ? $values['sku'] : null,
                'price' => $values['price'],
                'stock_quantity' => ($values['stock_quantity'] ?? null) === null ? null : (int) $values['stock_quantity'],
            ]);
            $variant->forceFill([
                'is_active' => true,
                'sort_order' => $sortOrder,
            ]);
            $product->variants()->save($variant);
            $savedIds[] = (int) $variant->getKey();
        }

        $removeVariants = $product->variants();

        if ($savedIds === []) {
            $removeVariants->delete();

            return;
        }

        $removeVariants->whereNotIn('id', $savedIds)->delete();
    }

    private function deleteStoredImage(string $path): void
    {
        if (preg_match('#^https?://#i', $path) === 1 || str_contains($path, '..')) {
            return;
        }

        $disk = Storage::disk((string) config('marketplace.disk', 'public'));

        if ($disk->exists($path) && ! $disk->delete($path)) {
            logger()->warning('A replaced marketplace product image could not be deleted.', ['path' => $path]);
        }
    }

    private function setDefaultCurrency(): void
    {
        $this->currencyCode = (string) Currency::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN code = 'USD' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('code')
            ->value('code');
    }

    private function currentSeller(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless($user->activeSellerSubscription() !== null && $user->sellerProfile()->exists(), 403);

        return $user;
    }
}
