<?php

namespace App\Livewire\GiftCards;

use App\Enums\OrderStatus;
use App\Models\GiftCardOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Gift-card orders'])]
class MerchantOrders extends Component
{
    use WithPagination;

    private const FILTERS = ['all', 'awaiting_delivery', 'delivered', 'completed', 'cancelled', 'disputed'];

    public string $status = 'all';

    public function updatedStatus(): void
    {
        $this->status = $this->validFilter($this->status);
        $this->resetPage();
    }

    public function filterStatus(string $status): void
    {
        $this->status = $this->validFilter($status);
        $this->resetPage();
    }

    public function render(): View
    {
        $seller = Auth::user();
        abort_unless($seller instanceof User, 403);

        $sellerOrders = Order::query()
            ->where('seller_id', $seller->getKey())
            ->where('metadata->source', 'gift_card');
        $statusCounts = (clone $sellerOrders)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $orders = GiftCardOrder::query()
            ->whereHas('orderItem.order', fn (Builder $order): Builder => $order
                ->where('seller_id', $seller->getKey())
                ->where('metadata->source', 'gift_card'))
            ->with([
                'orderItem.order.buyer:id,name',
                'orderItem.order.deliveries:id,order_id,seller_id,delivered_at',
            ])
            ->when($this->status !== 'all', function (Builder $query): void {
                $query->whereHas('orderItem.order', function (Builder $order): void {
                    $statuses = match ($this->status) {
                        'awaiting_delivery' => [OrderStatus::Paid],
                        'delivered' => [OrderStatus::Delivered, OrderStatus::AwaitingBuyerConfirmation],
                        'completed' => [OrderStatus::Completed],
                        'cancelled' => [
                            OrderStatus::Canceled,
                            OrderStatus::Refunded,
                            OrderStatus::PartiallyRefunded,
                            OrderStatus::RefundPending,
                        ],
                        'disputed' => [OrderStatus::Disputed, OrderStatus::Overdue],
                        default => [],
                    };

                    $order->whereIn('status', array_map(
                        static fn (OrderStatus $status): string => $status->value,
                        $statuses,
                    ));
                });
            })
            ->latest('id')
            ->paginate(12);

        return view('livewire.gift-cards.merchant-orders', [
            'orders' => $orders,
            'totalCount' => (int) $statusCounts->sum(),
            'awaitingDeliveryCount' => (int) $statusCounts->get(OrderStatus::Paid->value, 0),
            'deliveredCount' => (int) $statusCounts->get(OrderStatus::Delivered->value, 0)
                + (int) $statusCounts->get(OrderStatus::AwaitingBuyerConfirmation->value, 0),
            'completedCount' => (int) $statusCounts->get(OrderStatus::Completed->value, 0),
        ]);
    }

    private function validFilter(string $status): string
    {
        return \in_array($status, self::FILTERS, true) ? $status : 'all';
    }
}
