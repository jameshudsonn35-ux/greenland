<?php

namespace App\Livewire\GiftCards;

use App\Models\GiftCardOrder;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

final class Orders extends Component
{
    use WithPagination;

    public string $viewAs = 'all';

    public function updatedViewAs(): void
    {
        if (! in_array($this->viewAs, ['all', 'buying', 'selling'], true)) {
            $this->viewAs = 'all';
        }

        $this->resetPage();
    }

    public function render(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $orders = GiftCardOrder::query()
            ->with(['orderItem.order.buyer:id,name', 'orderItem.order.seller:id,name'])
            ->whereHas('orderItem.order', function ($query) use ($user): void {
                $query->where(fn ($participants) => $participants
                    ->where('buyer_id', $user->getKey())
                    ->orWhere('seller_id', $user->getKey()))
                    ->where('metadata->source', 'gift_card');

                if ($this->viewAs === 'buying') {
                    $query->where('buyer_id', $user->getKey());
                } elseif ($this->viewAs === 'selling') {
                    $query->where('seller_id', $user->getKey());
                }
            })
            ->latest('id')
            ->paginate(12);

        return view('livewire.gift-cards.orders', ['orders' => $orders, 'viewerId' => $user->getKey()]);
    }
}
