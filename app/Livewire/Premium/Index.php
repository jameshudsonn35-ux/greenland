<?php

declare(strict_types=1);

namespace App\Livewire\Premium;

use App\Models\PremiumCategory;
use App\Models\PremiumOrder;
use App\Models\PremiumService;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Premium subscriptions'])]
final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab', except: 'services')]
    public string $activeTab = 'services';

    public string $search = '';

    public string $sort = 'recommended';

    public string $activeCategorySlug = '';

    public ?string $selectedOrderReference = null;

    public function updatedSearch(): void
    {
        $this->search = mb_substr($this->search, 0, 100);
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, ['recommended', 'price_asc', 'price_desc', 'name'], true)) {
            $this->sort = 'recommended';
        }

        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['services', 'orders'], true) ? $tab : 'services';
    }

    public function selectCategory(string $slug): void
    {
        if ($slug !== '' && ! PremiumCategory::query()->active()->where('slug', $slug)->exists()) {
            return;
        }

        $this->activeCategorySlug = $slug;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'sort', 'activeCategorySlug']);
        $this->resetPage();
    }

    #[On('show-premium-orders')]
    public function showOrders(?string $reference = null): void
    {
        $this->activeTab = 'orders';
        $this->selectedOrderReference = $reference;
    }

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if (! in_array($this->activeTab, ['services', 'orders'], true)) {
            $this->activeTab = 'services';
        }

        $categories = PremiumCategory::query()
            ->active()
            ->withCount(['services as services_count' => fn (Builder $services): Builder => $services->purchasable()])
            ->ordered()
            ->get()
            ->filter(fn (PremiumCategory $category): bool => $category->services_count > 0)
            ->values();

        $activeCategory = $this->activeCategorySlug !== ''
            ? $categories->firstWhere('slug', $this->activeCategorySlug)
            : null;

        if ($this->activeCategorySlug !== '' && $activeCategory === null) {
            $this->activeCategorySlug = '';
        }

        $plans = fn (Builder|Relation $query): Builder|Relation => $query->where('is_active', true);
        $featured = PremiumService::query()
            ->purchasable()
            ->where('is_featured', true)
            ->with(['category', 'plans' => $plans])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(3)
            ->get();

        $servicesQuery = PremiumService::query()
            ->purchasable()
            ->with(['category', 'plans' => $plans])
            ->withMin(['plans as min_price' => $plans], 'price')
            ->when(filled($this->search), fn (Builder $query): Builder => $query->search(trim($this->search)))
            ->when($activeCategory, fn (Builder $query): Builder => $query->where('premium_category_id', $activeCategory->getKey()));

        match ($this->sort) {
            'price_asc' => $servicesQuery->orderBy('min_price')->orderBy('name'),
            'price_desc' => $servicesQuery->orderByDesc('min_price')->orderBy('name'),
            'name' => $servicesQuery->orderBy('name'),
            default => $servicesQuery->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name'),
        };

        $services = $servicesQuery->paginate(12);
        $activeOrders = PremiumOrder::query()
            ->active()
            ->whereHas('orderItem.order', fn (Builder $query): Builder => $query->where('buyer_id', $user->getKey()))
            ->count();

        return view('livewire.premium.index', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'featured' => $featured,
            'services' => $services,
            'activeOrders' => $activeOrders,
            'catalogCopy' => config('premium.copy.catalog'),
            'howItWorksCopy' => config('premium.copy.how_it_works'),
        ]);
    }
}
