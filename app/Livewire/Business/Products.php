<?php

namespace App\Livewire\Business;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Products and services'])]
class Products extends Component
{
    use WithPagination;

    private const STATUSES = ['all', 'draft', 'pending_review', 'active', 'paused', 'sold_out', 'rejected', 'archived'];

    private const SORTS = ['updated', 'title', 'price_asc', 'price_desc', 'sales'];

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(except: 'all', history: true)]
    public string $status = 'all';

    #[Url(as: 'category', except: '', history: true)]
    public string $category = '';

    #[Url(as: 'sort', except: 'updated', history: true)]
    public string $sort = 'updated';

    public function mount(): void
    {
        $user = $this->currentUser();
        $storeProfile = $user->sellerProfile()->first();

        if ($storeProfile === null || blank($storeProfile->store_name) || blank($storeProfile->slug)) {
            $this->redirectRoute('seller.profile.edit', navigate: true);

            return;
        }

        $this->search = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)), 0, 80);
        $this->status = in_array($this->status, self::STATUSES, true) ? $this->status : 'all';
        $this->category = $this->validCategory($this->category);
        $this->sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'updated';
    }

    public function updated(string $property): void
    {
        match ($property) {
            'search' => $this->search = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)), 0, 80),
            'status' => $this->status = in_array($this->status, self::STATUSES, true) ? $this->status : 'all',
            'category' => $this->category = $this->validCategory($this->category),
            'sort' => $this->sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'updated',
            default => null,
        };

        if (in_array($property, ['search', 'status', 'category', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = 'all';
        $this->category = '';
        $this->sort = 'updated';
        $this->resetPage();
    }

    public function filterStatus(string $status): void
    {
        $this->status = in_array($status, self::STATUSES, true) ? $status : 'all';
        $this->resetPage();
    }

    public function render(): View
    {
        $user = $this->currentUser();
        $excludedTypes = $this->excludedServiceTypes();
        $baseQuery = $this->productsQuery($user);
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $query = clone $baseQuery;

        if ($this->status !== 'all') {
            $query->where('status', $this->status);
        }

        if ($this->category !== '') {
            $query->whereHas('category', fn (Builder $category): Builder => $category->where('slug', $this->category));
        }

        if ($this->search !== '') {
            $query->where(function (Builder $products): void {
                $products->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('summary', 'like', '%'.$this->search.'%');
            });
        }

        match ($this->sort) {
            'title' => $query->orderBy('title')->orderByDesc('id'),
            'price_asc' => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'sales' => $query->orderByDesc('sales_count')->orderByDesc('id'),
            default => $query->orderByDesc('updated_at')->orderByDesc('id'),
        };

        return view('livewire.business.products', [
            'categories' => Category::query()
                ->whereHas('products', fn (Builder $products): Builder => $products->where('seller_id', $user->getKey()))
                ->when($excludedTypes !== [], fn (Builder $categories): Builder => $categories->whereNotIn('service_type', $excludedTypes))
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'products' => $query
                ->with('category:id,name')
                ->orderByDesc('id')
                ->paginate(12),
            'statusCounts' => $statusCounts,
            'totalCount' => (int) $statusCounts->sum(),
        ]);
    }

    private function productsQuery(User $user): Builder
    {
        $excludedTypes = $this->excludedServiceTypes();

        return Product::query()
            ->where('seller_id', $user->getKey())
            ->when($excludedTypes !== [], fn (Builder $products): Builder => $products
                ->whereDoesntHave('category', fn (Builder $category): Builder => $category->whereIn('service_type', $excludedTypes)));
    }

    /** @return list<string> */
    private function excludedServiceTypes(): array
    {
        return array_values(array_filter((array) setting('catalog.excluded_service_types', ['freelance']), 'is_string'));
    }

    private function validCategory(string $category): string
    {
        $query = Category::query()
            ->whereHas('products', fn (Builder $products): Builder => $products->where('seller_id', $this->currentUser()->getKey()))
            ->where('slug', $category);
        $excludedTypes = $this->excludedServiceTypes();

        if ($excludedTypes !== []) {
            $query->whereNotIn('service_type', $excludedTypes);
        }

        return $query->exists() ? $category : '';
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless($user->activeSellerSubscription() !== null && $user->sellerProfile()->exists(), 403);

        return $user;
    }
}
