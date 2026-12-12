<?php

namespace App\Livewire\Marketplace;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FavoriteToggle extends Component
{
    public const FAVORITES_UPDATED_EVENT = 'marketplace-favorites-updated';

    #[Locked]
    public int $productId;

    #[Locked]
    public bool $isFavorited = false;

    #[Locked]
    public string $size = 'md';

    public function mount(int $productId, bool $isFavorited = false, string $size = 'md'): void
    {
        $this->productId = $productId;
        $this->isFavorited = $isFavorited;
        $this->size = in_array($size, ['md', 'lg'], true) ? $size : 'md';
    }

    public function toggle(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $product = Product::query()
            ->purchasable()
            ->whereKey($this->productId)
            ->whereHas('category', static fn (Builder $category): Builder => $category->where('is_active', true))
            ->firstOrFail();

        $changes = $user->favoriteProducts()->toggle($product->getKey());
        $this->isFavorited = in_array($product->getKey(), $changes['attached'], true);
        $this->dispatch(self::FAVORITES_UPDATED_EVENT);
    }

    public function render(): View
    {
        return view('livewire.marketplace.favorite-toggle');
    }
}
