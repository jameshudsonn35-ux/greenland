<?php

namespace App\Livewire\Boost;

use App\Support\Boost\BoostStates;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class BoostOrders extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'active', 'completed', 'refunded'], true) ? $filter : 'all';
        $this->resetPage();
    }

    public function render()
    {
        $orders = DB::table('orders as o')
            ->join('order_items as i', 'i.order_id', '=', 'o.id')
            ->leftJoin('provider_order_attempts as a', fn ($j) => $j->on('a.order_item_id', '=', 'i.id')->where('a.state', '!=', BoostStates::A_FAILED))
            ->where('o.buyer_id', auth()->id())->where('i.fulfillment_mode', BoostStates::FULFILLMENT_MODE)
            ->when($this->filter === 'active', fn ($q) => $q->whereIn('o.status', BoostStates::ORDER_OPEN))
            ->when($this->filter === 'completed', fn ($q) => $q->where('o.status', BoostStates::ORDER_COMPLETED))
            ->when($this->filter === 'refunded', fn ($q) => $q->whereIn('o.status', [BoostStates::ORDER_REFUNDED, BoostStates::ORDER_PARTIALLY_REFUNDED, BoostStates::ORDER_CANCELED]))
            ->orderByDesc('o.id')
            ->select(['o.order_number', 'o.status', 'o.total', 'o.currency_code', 'o.created_at', 'i.title_snapshot', 'i.quantity', 'i.target', 'a.state as attempt_state', 'a.quantity_delivered'])
            ->paginate(10);

        return view('livewire.boost.boost-orders', ['orders' => $orders])
            ->layout((string) config('boost.layout', 'layouts::app'), ['title' => __('Boosting orders')]);
    }
}