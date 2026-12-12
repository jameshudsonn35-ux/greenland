<?php

namespace App\Livewire\Marketplace;

use App\Models\User;
use App\Services\Marketplace\MarketplaceCatalog;
use App\Support\Marketplace\BrowseFilters;
use App\Support\Marketplace\CategoryNode;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class ListingBrowser extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '', history: true)]
    public string $search = '';

    #[Url(as: 'category', except: '', history: true)]
    public string $category = '';

    #[Url(as: 'sort', except: 'recommended', history: true)]
    public string $sort = 'recommended';

    #[Url(as: 'instant', except: false, history: true)]
    public bool $instant = false;

    #[Url(as: 'stock', except: false, history: true)]
    public bool $inStock = false;

    #[Url(as: 'platform', except: '', history: true)]
    public string $platform = '';

    #[Url(as: 'min', except: '', history: true)]
    public string $minPrice = '';

    #[Url(as: 'max', except: '', history: true)]
    public string $maxPrice = '';

    public function mount(): void
    {
        $this->sanitizeState();
    }

    public function updated(): void
    {
        $this->sanitizeState();
        $this->resetPage();
    }

    public function selectCategory(?string $category): void
    {
        $this->category = $category ?? '';
        $this->platform = '';
        $this->sanitizeState();
        $this->resetPage();
    }

    public function removeFilter(string $filter): void
    {
        switch ($filter) {
            case 'search':
                $this->search = '';
                break;
            case 'category':
                $this->category = '';
                break;
            case 'platform':
                $this->platform = '';
                break;
            case 'instant':
                $this->instant = false;
                break;
            case 'inStock':
                $this->inStock = false;
                break;
            case 'price':
                $this->minPrice = '';
                $this->maxPrice = '';
                break;
            default:
                abort(404);
        }

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->category = '';
        $this->sort = (string) setting('catalog.default_sort', 'recommended');
        $this->instant = false;
        $this->inStock = false;
        $this->platform = '';
        $this->minPrice = '';
        $this->maxPrice = '';
        $this->resetPage();
    }

    public function render(MarketplaceCatalog $catalog): View
    {
        $filters = $this->filters();
        $tree = $catalog->categoryTree();
        $activeCategory = $catalog->findNode($tree, $filters->category);
        $categoryIds = $activeCategory === null
            ? null
            : [
                $activeCategory->id,
                ...array_map(static fn (CategoryNode $child): int => $child->id, $activeCategory->children),
            ];
        $page = max(1, $this->getPage());
        $listings = $catalog->browse(
            $filters,
            (int) setting('catalog.listings_per_page', 24),
            $page,
            $categoryIds,
        );
        $featured = $filters->isDefault() && $page === 1
            ? $catalog->featured((int) setting('catalog.featured_count', 8))
            : collect();
        $user = auth()->user();
        $favoriteProductIds = $user instanceof User
            ? $user->favoriteProducts()
                ->whereKey($featured->pluck('id')->merge($listings->getCollection()->pluck('id'))->unique()->values())
                ->pluck('products.id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all()
            : [];

        return view('livewire.marketplace.listing-browser', [
            'filters' => $filters,
            'tree' => $tree,
            'activeCategory' => $activeCategory,
            'platforms' => $catalog->platforms($filters->category, $categoryIds),
            'listings' => $listings,
            'featured' => $featured,
            'favoriteProductIds' => $favoriteProductIds,
            'sorts' => (array) config('marketplace.sorts'),
        ]);
    }

    private function filters(): BrowseFilters
    {
        return BrowseFilters::sanitize([
            'search' => $this->search,
            'category' => $this->category,
            'sort' => $this->sort,
            'instantOnly' => $this->instant,
            'inStockOnly' => $this->inStock,
            'platform' => $this->platform,
            'minPrice' => $this->minPrice,
            'maxPrice' => $this->maxPrice,
        ], (string) setting('catalog.default_sort', 'recommended'), (int) setting('catalog.search_min_length', 2));
    }

    private function sanitizeState(): void
    {
        $this->search = mb_substr(
            trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)),
            0,
            (int) config('marketplace.search.max_length', 60),
        );

        $filters = $this->filters();
        $this->category = $filters->category ?? '';
        $this->sort = $filters->sort;
        $this->instant = $filters->instantOnly;
        $this->inStock = $filters->inStockOnly;
        $this->platform = $filters->platform ?? '';
    }
}
