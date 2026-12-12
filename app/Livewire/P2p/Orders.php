<?php

namespace App\Livewire\P2p;

use App\Enums\P2pOrderStatus;
use App\Models\Currency;
use App\Models\P2pOrder;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'P2P orders'])]
class Orders extends Component
{
    use WithPagination;

    #[Url(as: 'side', except: 'buying')]
    public string $side = 'buying';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public function mount(): void
    {
        if (request()->routeIs('merchant.p2p.orders')) {
            $seller = auth()->user();

            if (! $seller instanceof User) {
                abort(403);
            }

            if (! $seller->p2pMerchant()->exists()) {
                $this->redirectRoute('merchant.p2p.profile', navigate: true);

                return;
            }

            $this->side = 'selling';
        } else {
            $this->side = 'buying';
        }

        $this->sanitizeStatus();
    }

    public function setSide(string $side): void
    {
        if ($side === 'selling') {
            $this->redirectRoute('merchant.p2p.orders', ['status' => $this->status], navigate: true);

            return;
        }

        $this->redirectRoute('p2p.orders', ['status' => $this->status], navigate: true);
    }

    public function updatedStatus(): void
    {
        $this->sanitizeStatus();
        $this->resetPage();
    }

    public function render(): View
    {
        $this->sanitizeStatus();

        $column = $this->side === 'selling' ? 'merchant_id' : 'buyer_id';
        $baseQuery = P2pOrder::query()->where($column, auth()->id());
        $counts = (clone $baseQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $orders = (clone $baseQuery)
            ->with(['asset', 'network', 'merchant'])
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);
        $fiatDecimals = Currency::query()
            ->whereIn('code', $orders->getCollection()->pluck('fiat_currency')->unique())
            ->pluck('decimal_places', 'code')
            ->all();

        return view('livewire.p2p.orders', [
            'orders' => $orders,
            'counts' => $counts,
            'statuses' => P2pOrderStatus::cases(),
            'orderTotal' => (int) $counts->sum(),
            'fiatDecimals' => $fiatDecimals,
        ]);
    }

    private function sanitizeStatus(): void
    {
        $validStatuses = array_map(
            static fn (P2pOrderStatus $status): string => $status->value,
            P2pOrderStatus::cases(),
        );

        if (! \in_array($this->status, $validStatuses, true)) {
            $this->status = '';
        }
    }
}
