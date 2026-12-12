<?php

namespace App\Livewire\Marketplace;

use App\Models\User;
use App\Services\Marketplace\MarketplaceCatalog;
use App\Support\Marketplace\Listing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Saved services'])]
class SavedListings extends Component
{
    use WithPagination;

    #[Computed]
    public function listings(): LengthAwarePaginator
    {
        return app(MarketplaceCatalog::class)->saved(
            $this->user(),
            (int) setting('catalog.listings_per_page', 24),
            max(1, $this->getPage()),
        );
    }

    #[On(FavoriteToggle::FAVORITES_UPDATED_EVENT)]
    public function favoritesUpdated(): void
    {
        unset($this->listings);
    }

    public function render(): View
    {
        $listings = $this->listings;

        if ($listings->isEmpty() && $listings->currentPage() > 1) {
            $this->setPage($listings->lastPage());
            unset($this->listings);
            $listings = $this->listings;
        }

        return view('livewire.marketplace.saved-listings', [
            'listings' => $listings,
            'favoriteProductIds' => $listings->getCollection()
                ->map(static fn (Listing $listing): int => $listing->id)
                ->all(),
        ]);
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
