<?php

namespace App\Services\Marketplace;

use App\Models\User;
use App\Support\Marketplace\BrowseFilters;
use App\Support\Marketplace\CategoryNode;
use App\Support\Marketplace\Listing;
use App\Support\Marketplace\ListingVariant;
use App\Support\Marketplace\MarketplaceMedia;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Read side of the marketplace. Uses the query builder and returns plain DTOs, so it depends only on table
 * columns. It never selects stock item contents, credentials or seller emails.
 */
final class MarketplaceCatalog
{
    private const CARD = [
        'p.id', 'p.slug', 'p.title', 'p.summary', 'p.platform', 'p.fulfillment_mode', 'p.delivery_estimate',
        'p.price', 'p.compare_at_price', 'p.currency_code', 'p.stock_quantity', 'p.is_featured', 'p.badge',
        'p.rating_avg', 'p.reviews_count', 'p.sales_count', 'p.seller_id', 'p.category_id', 'p.min_quantity',
        'p.max_quantity', 'p.media_type', 'p.image', 'p.image_alt',
        'c.name as category_name', 'c.slug as category_slug', 'u.name as seller_name',
    ];

    /** Active, published listings in marketplace categories. */
    private function listings(?array $excludedServiceTypes = null): Builder
    {
        $excludedServiceTypes ??= $this->excludedServiceTypes();

        return DB::table('products as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('users as u', 'u.id', '=', 'p.seller_id')
            ->where('p.status', 'active')
            ->whereNull('p.deleted_at')
            ->whereNull('c.deleted_at')
            ->where('c.is_active', true)
            ->where('c.requires_provider', false)
            ->where('c.is_admin_fulfilled', false)
            ->when($excludedServiceTypes !== [], fn (Builder $q) => $q->whereNotIn('c.service_type', $excludedServiceTypes))
            // a listing whose seller account no longer exists is never shown
            ->where(fn (Builder $q) => $q->whereNull('p.seller_id')->orWhereNotNull('u.id'))
            ->where(fn (Builder $q) => $q->whereNull('p.published_at')->orWhere('p.published_at', '<=', now()));
    }

    public function browse(BrowseFilters $filters, int $perPage, int $page, ?array $categoryIds = null): LengthAwarePaginator
    {
        $query = $this->listings()->select(self::CARD);

        if ($filters->category !== null) {
            $ids = $categoryIds ?? $this->categoryIds($filters->category);
            $query->whereIn('p.category_id', $ids === [] ? [0] : $ids);
        }

        foreach ($filters->likeTerms() as $term) {
            $query->where(function (Builder $w) use ($term) {
                $w->whereRaw("LOWER(p.title) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("LOWER(p.summary) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("LOWER(p.platform) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("LOWER(c.name) LIKE ? ESCAPE '!'", [$term]);
            });
        }

        if ($filters->instantOnly) {
            $query->where('p.fulfillment_mode', 'instant_stock');
        }

        if ($filters->inStockOnly) {
            $query->where(fn (Builder $w) => $w->whereNull('p.stock_quantity')->orWhere('p.stock_quantity', '>', 0));
        }

        if ($filters->platform !== null) {
            $query->whereRaw('LOWER(p.platform) = ?', [mb_strtolower($filters->platform)]);
        }

        if ($filters->minPrice !== null) {
            $query->where('p.price', '>=', $filters->minPrice);
        }

        if ($filters->maxPrice !== null) {
            $query->where('p.price', '<=', $filters->maxPrice);
        }

        match ($filters->sort) {
            'newest' => $query->orderByDesc('p.published_at')->orderByDesc('p.id'),
            'selling' => $query->orderByDesc('p.sales_count')->orderByDesc('p.id'),
            'rated' => $query->orderByDesc('p.rating_avg')->orderByDesc('p.reviews_count')->orderByDesc('p.id'),
            'price_asc' => $query->orderBy('p.price')->orderBy('p.id'),
            'price_desc' => $query->orderByDesc('p.price')->orderByDesc('p.id'),
            default => $query->orderByDesc('p.is_featured')->orderByDesc('p.sales_count')->orderByDesc('p.rating_avg')->orderByDesc('p.id'),
        };

        $min = (int) config('marketplace.per_page.min', 6);
        $max = (int) config('marketplace.per_page.max', 48);

        return $query
            ->paginate(max($min, min($max, $perPage)), ['*'], 'page', max(1, $page))
            ->through(fn (object $row) => Listing::fromRow($row));
    }

    /** @return LengthAwarePaginator<int, Listing> */
    public function sellerListings(int $sellerId, BrowseFilters $filters, int $perPage, int $page): LengthAwarePaginator
    {
        $query = $this->listings()
            ->where('p.seller_id', $sellerId)
            ->select(self::CARD);

        if ($filters->category !== null) {
            $query->where('c.slug', $filters->category);
        }

        foreach ($filters->likeTerms() as $term) {
            $query->where(function (Builder $where) use ($term): void {
                $where->whereRaw("LOWER(p.title) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("LOWER(p.summary) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("LOWER(p.platform) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("LOWER(c.name) LIKE ? ESCAPE '!'", [$term]);
            });
        }

        match ($filters->sort) {
            'newest' => $query->orderByDesc('p.published_at')->orderByDesc('p.id'),
            'selling' => $query->orderByDesc('p.sales_count')->orderByDesc('p.id'),
            'price_asc' => $query->orderBy('p.price')->orderBy('p.id'),
            'price_desc' => $query->orderByDesc('p.price')->orderByDesc('p.id'),
            default => $query->orderByDesc('p.is_featured')->orderByDesc('p.sales_count')->orderByDesc('p.rating_avg')->orderByDesc('p.id'),
        };

        $min = (int) config('marketplace.per_page.min', 6);
        $max = (int) config('marketplace.per_page.max', 48);

        return $query
            ->paginate(max($min, min($max, $perPage)), ['*'], 'page', max(1, $page))
            ->through(fn (object $row) => Listing::fromRow($row));
    }

    /**
     * @return list<array{slug: string, name: string, count: int}>
     */
    public function sellerCategories(int $sellerId): array
    {
        return $this->listings()
            ->where('p.seller_id', $sellerId)
            ->select('c.slug', 'c.name')
            ->selectRaw('COUNT(*) as listing_count')
            ->groupBy('c.slug', 'c.name')
            ->orderBy('c.name')
            ->get()
            ->map(static fn (object $row): array => [
                'slug' => (string) $row->slug,
                'name' => (string) $row->name,
                'count' => (int) $row->listing_count,
            ])
            ->all();
    }

    public function saved(User $user, int $perPage, int $page): LengthAwarePaginator
    {
        $min = (int) config('marketplace.per_page.min', 6);
        $max = (int) config('marketplace.per_page.max', 48);

        return $this->listings()
            ->join('product_favorites as pf', 'pf.product_id', '=', 'p.id')
            ->where('pf.user_id', $user->getKey())
            ->select(self::CARD)
            ->orderByDesc('pf.created_at')
            ->orderByDesc('p.id')
            ->paginate(max($min, min($max, $perPage)), ['*'], 'page', max(1, $page))
            ->through(fn (object $row) => Listing::fromRow($row));
    }

    /** @return Collection<int, Listing> */
    public function featured(int $limit): Collection
    {
        if ($limit < 1) {
            return collect();
        }

        return $this->listings()->select(self::CARD)
            ->where('p.is_featured', true)
            ->orderByDesc('p.sales_count')->orderByDesc('p.id')
            ->limit(min(24, $limit))->get()
            ->map(fn (object $row) => Listing::fromRow($row));
    }

    /** @return Collection<int, Listing> */
    public function related(Listing $listing, int $limit): Collection
    {
        if ($limit < 1) {
            return collect();
        }

        return $this->listings()->select(self::CARD)
            ->where('p.category_id', $listing->categoryId)
            ->where('p.id', '!=', $listing->id)
            ->orderByDesc('p.is_featured')->orderByDesc('p.sales_count')->orderByDesc('p.id')
            ->limit(min(12, $limit))->get()
            ->map(fn (object $row) => Listing::fromRow($row));
    }

    /** @return Collection<int, Listing> */
    public function moreFromSeller(Listing $listing, int $limit): Collection
    {
        if ($listing->sellerId === null || $limit < 1) {
            return collect();
        }

        return $this->listings()->select(self::CARD)
            ->where('p.seller_id', $listing->sellerId)
            ->where('p.id', '!=', $listing->id)
            ->orderByDesc('p.sales_count')->orderByDesc('p.id')
            ->limit(min(12, $limit))->get()
            ->map(fn (object $row) => Listing::fromRow($row));
    }

    /**
     * Everything the listing page needs, or null when it is not publicly visible.
     *
     * @return array{listing: Listing, variants: list<ListingVariant>, gallery: list<array{url: string, alt: string}>, specs: list<array{label: string, value: string}>, parent: ?object}|null
     */
    public function detail(string $slug): ?array
    {
        $row = $this->listings()
            ->select([...self::CARD, 'p.description', 'p.terms'])
            ->where('p.slug', $slug)
            ->first();

        if ($row === null) {
            return null;
        }

        $listing = Listing::fromRow($row);

        return [
            'listing' => $listing,
            'variants' => $this->variants($listing),
            'gallery' => $this->gallery($listing, $row),
            'specs' => $this->specs($listing),
            'parent' => $this->parentCategory($listing->categoryId),
        ];
    }

    /** @return list<CategoryNode> two-level tree of visible categories with live listing counts */
    public function categoryTree(): array
    {
        $excludedServiceTypes = $this->excludedServiceTypes();
        $cacheKey = 'marketplace.catalog.category-directory.'.sha1(json_encode($excludedServiceTypes, JSON_THROW_ON_ERROR));

        /** @var array{rows: list<array<string, mixed>>, counts: array<int|string, int|string>} $directory */
        $directory = Cache::remember($cacheKey, 30, function () use ($excludedServiceTypes): array {
            $rows = DB::table('categories as c')
                ->whereNull('c.deleted_at')
                ->where('c.is_active', true)
                ->where('c.requires_provider', false)
                ->where('c.is_admin_fulfilled', false)
                ->when($excludedServiceTypes !== [], fn (Builder $q) => $q->whereNotIn('c.service_type', $excludedServiceTypes))
                ->orderBy('c.sort_order')->orderBy('c.name')
                ->get(['c.id', 'c.parent_id', 'c.slug', 'c.name', 'c.description', 'c.media_type', 'c.image', 'c.banner_image'])
                ->map(static fn (object $row): array => (array) $row)
                ->all();

            $counts = $this->listings($excludedServiceTypes)
                ->select('p.category_id', DB::raw('count(*) as total'))
                ->groupBy('p.category_id')
                ->pluck('total', 'category_id')
                ->all();

            return ['rows' => $rows, 'counts' => $counts];
        });

        $rows = collect($directory['rows'])->map(static fn (array $row): object => (object) $row);
        $counts = collect($directory['counts']);

        $hideEmpty = setting_bool('catalog.hide_empty_categories', false);
        $byParent = $rows->groupBy(fn (object $r) => $r->parent_id ?? 0);

        $make = function (object $row, array $children) use ($counts): CategoryNode {
            $own = (int) ($counts[$row->id] ?? 0);

            return new CategoryNode(
                id: (int) $row->id,
                parentId: $row->parent_id !== null ? (int) $row->parent_id : null,
                slug: (string) $row->slug,
                name: (string) $row->name,
                description: $row->description,
                imageUrl: MarketplaceMedia::forRow($row),
                bannerUrl: MarketplaceMedia::url($row->banner_image),
                count: $own + array_sum(array_map(fn (CategoryNode $c) => $c->count, $children)),
                children: $children,
            );
        };

        $tree = [];

        foreach ($byParent->get(0, collect()) as $root) {
            $children = [];

            foreach ($byParent->get($root->id, collect()) as $child) {
                $node = $make($child, []);

                if (! $hideEmpty || $node->count > 0) {
                    $children[] = $node;
                }
            }

            $node = $make($root, $children);

            if (! $hideEmpty || $node->count > 0) {
                $tree[] = $node;
            }
        }

        return $tree;
    }

    /** @param list<CategoryNode> $tree */
    public function findNode(array $tree, ?string $slug): ?CategoryNode
    {
        if ($slug === null) {
            return null;
        }

        foreach ($tree as $node) {
            if ($node->slug === $slug) {
                return $node;
            }

            foreach ($node->children as $child) {
                if ($child->slug === $slug) {
                    return $child;
                }
            }
        }

        return null;
    }

    /** @return list<string> */
    public function platforms(?string $categorySlug, ?array $categoryIds = null): array
    {
        $excludedServiceTypes = $this->excludedServiceTypes();
        $ids = $categorySlug === null ? null : ($categoryIds ?? $this->categoryIds($categorySlug));
        $cacheKey = 'marketplace.catalog.platforms.'.sha1(json_encode([$ids, $excludedServiceTypes], JSON_THROW_ON_ERROR));

        return Cache::remember($cacheKey, 30, function () use ($ids, $excludedServiceTypes): array {
            $query = $this->listings($excludedServiceTypes)->whereNotNull('p.platform')->where('p.platform', '!=', '');

            if ($ids !== null) {
                $query->whereIn('p.category_id', $ids === [] ? [0] : $ids);
            }

            return $query->distinct()->orderBy('p.platform')->limit(30)->pluck('p.platform')->map(fn ($p) => (string) $p)->all();
        });
    }

    /** @return list<string> */
    private function excludedServiceTypes(): array
    {
        return array_values(array_filter((array) setting('catalog.excluded_service_types', ['freelance']), 'is_string'));
    }

    /** @return list<int> the category and its direct children */
    private function categoryIds(string $slug): array
    {
        $category = DB::table('categories')->where('slug', $slug)->whereNull('deleted_at')->first(['id']);

        if ($category === null) {
            return [];
        }

        $children = DB::table('categories')->where('parent_id', $category->id)->whereNull('deleted_at')->pluck('id')->all();

        return array_map('intval', [$category->id, ...$children]);
    }

    private function parentCategory(int $categoryId): ?object
    {
        $parentId = DB::table('categories')->where('id', $categoryId)->value('parent_id');

        return $parentId === null ? null : DB::table('categories')->where('id', $parentId)->first(['slug', 'name']);
    }

    /** @return list<ListingVariant> */
    private function variants(Listing $listing): array
    {
        return DB::table('product_variants')
            ->where('product_id', $listing->id)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'name', 'price', 'stock_quantity'])
            ->map(function (object $v) use ($listing) {
                $price = MoneyMath::normalize($v->price);

                return new ListingVariant(
                    id: (int) $v->id,
                    name: (string) $v->name,
                    price: $price,
                    priceLabel: MoneyFormatter::format($price, $listing->currency),
                    stock: $v->stock_quantity !== null ? (int) $v->stock_quantity : null,
                );
            })->all();
    }

    /** @return list<array{url: string, alt: string}> */
    private function gallery(Listing $listing, object $row): array
    {
        $images = DB::table('product_media')
            ->where('product_id', $listing->id)->where('type', 'image')
            ->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')
            ->limit(12)->get(['path', 'alt'])
            ->map(fn (object $m) => ['url' => MarketplaceMedia::url($m->path), 'alt' => (string) ($m->alt ?: $listing->title)])
            ->filter(fn (array $m) => $m['url'] !== null)
            ->values()->all();

        if ($images === [] && $listing->imageUrl !== null) {
            $images[] = ['url' => $listing->imageUrl, 'alt' => $listing->imageAlt ?: $listing->title];
        }

        return $images;
    }

    /** @return list<array{label: string, value: string}> */
    private function specs(Listing $listing): array
    {
        return DB::table('product_attribute_values as v')
            ->join('category_attributes as a', 'a.id', '=', 'v.category_attribute_id')
            ->where('v.product_id', $listing->id)
            ->where('a.is_visible_to_buyer', true)
            ->whereNotNull('v.value')->where('v.value', '!=', '')
            ->orderBy('a.sort_order')->orderBy('a.id')
            ->get(['a.label', 'a.input_type', 'a.options', 'v.value'])
            ->map(function (object $s) {
                $options = is_string($s->options) ? (json_decode($s->options, true) ?: []) : [];
                $value = (string) $s->value;

                $display = match ($s->input_type) {
                    'boolean' => in_array(strtolower($value), ['1', 'true', 'yes'], true) ? __('Yes') : __('No'),
                    'select' => (string) ($options[$value] ?? $value),
                    default => $value,
                };

                return ['label' => (string) $s->label, 'value' => $display];
            })->all();
    }
}
