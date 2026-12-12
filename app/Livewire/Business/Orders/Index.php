<?php

namespace App\Livewire\Business\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Customer orders'])]
final class Index extends Component
{
    use WithPagination;

    private const FILTER_STATUSES = [
        'all' => [],
        'awaiting_response' => ['paid'],
        'in_progress' => ['seller_accepted', 'in_progress'],
        'delivered' => ['delivered', 'awaiting_buyer_confirmation'],
        'completed' => ['completed'],
        'attention' => ['disputed', 'overdue', 'cancellation_requested', 'refund_pending', 'partially_refunded'],
        'closed' => ['refunded', 'canceled'],
    ];

    private const FILTER_LABELS = [
        'all' => 'All orders',
        'awaiting_response' => 'Awaiting response',
        'in_progress' => 'In progress',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'attention' => 'Needs attention',
        'closed' => 'Closed',
    ];

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(except: 'all', history: true)]
    public string $status = 'all';

    public function updated(string $property): void
    {
        $this->sanitizeFilters();

        if (\in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function filterStatus(string $status): void
    {
        $this->status = \array_key_exists($status, self::FILTER_STATUSES) ? $status : 'all';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = 'all';
        $this->resetPage();
    }

    public function render(): View
    {
        $this->sanitizeFilters();

        $seller = auth()->user();
        abort_unless($seller instanceof User, 403);
        abort_unless($seller->activeSellerSubscription() !== null && $seller->sellerProfile()->exists(), 403);

        $baseQuery = Order::query()->forMarketplaceSeller($seller);
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $query = clone $baseQuery;
        $statuses = self::FILTER_STATUSES[$this->status];

        if ($statuses !== []) {
            $query->whereIn('status', $statuses);
        }

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(fn (Builder $orders): Builder => $orders
                ->where('order_number', 'like', '%'.$search.'%')
                ->orWhereHas('buyer', fn (Builder $buyer): Builder => $buyer->where('name', 'like', '%'.$search.'%'))
                ->orWhereHas('items', fn (Builder $items): Builder => $items->where('title_snapshot', 'like', '%'.$search.'%')));
        }

        $orders = $query
            ->with([
                'buyer:id,name,avatar',
                'items' => fn (HasMany $items): HasMany => $items->select([
                    'id',
                    'order_id',
                    'title_snapshot',
                    'quantity',
                    'image_snapshot',
                ]),
            ])
            ->withCount([
                'messages as public_messages_count' => fn (Builder $messages): Builder => $messages
                    ->whereNull('deleted_at')
                    ->where('is_internal', false),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        foreach ($orders as $order) {
            $order->setAttribute('business_status_label', $this->statusLabel($order->status));
            $order->setAttribute('business_status_tone', $this->statusTone($order->status));
        }

        $filters = [];

        foreach (self::FILTER_LABELS as $key => $label) {
            $filters[$key] = [
                'key' => $key,
                'label' => __($label),
                'count' => $this->countForFilter($key, $statusCounts),
            ];
        }

        return view('livewire.business.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
        ]);
    }

    private function sanitizeFilters(): void
    {
        $this->search = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)), 0, 80);

        if (! \array_key_exists($this->status, self::FILTER_STATUSES)) {
            $this->status = 'all';
        }
    }

    private function countForFilter(string $filter, Collection $statusCounts): int
    {
        if ($filter === 'all') {
            return (int) $statusCounts->sum();
        }

        return array_sum(array_map(
            static fn (string $status): int => (int) $statusCounts->get($status, 0),
            self::FILTER_STATUSES[$filter],
        ));
    }

    private function statusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::PendingPayment => __('Awaiting payment'),
            OrderStatus::Paid => __('Payment received'),
            OrderStatus::SellerAccepted => __('Accepted by seller'),
            OrderStatus::InProgress => __('In progress'),
            OrderStatus::Delivered, OrderStatus::AwaitingBuyerConfirmation => __('Delivered'),
            OrderStatus::Disputed => __('In dispute'),
            OrderStatus::Overdue => __('Overdue'),
            OrderStatus::Completed => __('Completed'),
            OrderStatus::CancellationRequested => __('Cancellation requested'),
            OrderStatus::RefundPending => __('Refund pending'),
            OrderStatus::PartiallyRefunded => __('Partially refunded'),
            OrderStatus::Refunded => __('Refunded'),
            OrderStatus::Canceled => __('Canceled'),
        };
    }

    private function statusTone(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Completed => 'success',
            OrderStatus::Refunded, OrderStatus::Canceled => 'muted',
            OrderStatus::Disputed, OrderStatus::Overdue, OrderStatus::CancellationRequested,
            OrderStatus::RefundPending, OrderStatus::PartiallyRefunded => 'warning',
            OrderStatus::Paid => 'info',
            default => 'info',
        };
    }
}
