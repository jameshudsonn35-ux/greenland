<?php

declare(strict_types=1);

namespace App\Livewire\Gifts;

use App\Enums\GiftDeliveryStatus;
use App\Models\Gift;
use App\Models\GiftCategory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Send a gift'])]
final class Index extends Component
{
    use WithPagination;

    private const SORTS = ['recommended', 'newest', 'price_asc', 'price_desc', 'popular'];

    #[Url(except: 'shop')]
    public string $tab = 'shop';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: 'recommended')]
    public string $sort = 'recommended';

    public ?string $selectedOrderReference = null;

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'category', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'orders' ? 'orders' : 'shop';
    }

    public function selectCategory(string $slug): void
    {
        $this->category = $slug;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'category']);
        $this->sort = 'recommended';
        $this->resetPage();
    }

    #[On('show-gift-orders')]
    public function showOrders(?string $reference = null): void
    {
        $this->tab = 'orders';
        $this->selectedOrderReference = $reference;
    }

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        $sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'recommended';
        $categories = $this->categories();
        $activeCategory = $this->category !== ''
            ? $categories->firstWhere('slug', $this->category)
            : null;

        return view('livewire.gifts.index', [
            'activeTab' => $this->tab === 'orders' ? 'orders' : 'shop',
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'sort' => $sort,
            'gifts' => $this->tab === 'orders' ? null : $this->gifts($activeCategory, $sort),
            'activeOrders' => Order::query()
                ->where('buyer_id', $user->getKey())
                ->whereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'physical_gift')
                    ->whereHas('giftDelivery', fn (Builder $deliveries): Builder => $deliveries
                        ->whereIn('status', GiftDeliveryStatus::activeValues())))
                ->count(),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Gift>
     */
    private function gifts(?GiftCategory $category, string $sort): LengthAwarePaginator
    {
        $query = Gift::query()->purchasable()->with('category');

        if ($category !== null) {
            $query->where('gift_category_id', $category->getKey());
        }

        $term = trim(mb_substr($this->search, 0, 100));

        if ($term !== '') {
            $query->search($term);
        }

        match ($sort) {
            'newest' => $query->latest('id'),
            'price_asc' => $query->orderBy('currency_code')->orderBy('price_minor')->orderBy('id'),
            'price_desc' => $query->orderBy('currency_code')->orderByDesc('price_minor')->orderBy('id'),
            'popular' => $query->orderByDesc('sold_count')->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sold_count')->orderBy('sort_order')->orderBy('id'),
        };

        return $query->paginate(12);
    }

    /**
     * @return Collection<int, GiftCategory>
     */
    private function categories(): Collection
    {
        return GiftCategory::query()
            ->active()
            ->ordered()
            ->withCount(['gifts as gifts_count' => fn (Builder $gifts): Builder => $gifts->available()])
            ->get();
    }
}
