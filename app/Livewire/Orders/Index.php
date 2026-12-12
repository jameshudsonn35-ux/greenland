<?php

declare(strict_types=1);

namespace App\Livewire\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'My orders'])]
final class Index extends Component
{
    use WithPagination;

    private const TABS = [
        'all' => 'All orders',
        'marketplace' => 'Marketplace',
        'boost' => 'Social boost',
        'gift_cards' => 'Gift cards',
        'gifts' => 'Gifts',
        'topups' => 'Top-ups',
        'numbers' => 'Numbers',
        'p2p' => 'P2P trading',
        'proxies' => 'Proxies',
        'premium' => 'Premium',
        'websites' => 'Websites',
        'domains' => 'Domains',
        'freelance' => 'Freelance',
    ];

    #[Url(as: 'type', except: 'all')]
    public string $type = 'all';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public function setType(string $type): void
    {
        $this->type = array_key_exists($type, self::TABS) ? $type : 'all';
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->sanitizeFilters();
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->sanitizeFilters();
        $this->resetPage();
    }

    public function render(): View
    {
        $this->sanitizeFilters();

        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $orders = Order::query()
            ->where('buyer_id', $user->getKey())
            ->when($this->status !== '', fn (Builder $query): Builder => $query->where('status', $this->status))
            ->when($this->type !== 'all', fn (Builder $query): Builder => $this->applyTypeFilter($query, $this->type))
            ->with([
                'items' => fn (HasMany $query): HasMany => $query->select([
                    'id',
                    'order_id',
                    'title_snapshot',
                    'quantity',
                    'line_total',
                    'currency_code',
                    'fulfillment_mode',
                    'gift_id',
                    'boost_service_id',
                ]),
                'items.giftDelivery:id,order_item_id',
                'items.premiumOrder:id,order_item_id',
                'items.giftCardOrder:id,order_item_id',
                'items.topupOrder:id,order_item_id',
                'items.proxyOrder:id,order_item_id',
                'items.freelanceProject:id,order_item_id',
                'items.p2pOrder:id,order_item_id',
                'items.websiteProject:id,order_item_id',
                'items.domainOrder:id,order_item_id',
                'items.numberActivations:id,order_item_id',
                'items.numberRentals:id,order_item_id',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        foreach ($orders as $order) {
            $order->setAttribute('history_status_label', $this->statusLabel($order->status));
            $order->setAttribute('history_status_tone', $this->statusTone($order->status));

            foreach ($order->items as $item) {
                $item->setAttribute('history_category', $this->categoryForItem($item, $order->metadata ?? []));
            }
        }

        return view('livewire.orders.index', [
            'orders' => $orders,
            'tabs' => self::TABS,
            'statuses' => array_map(
                fn (OrderStatus $status): array => [
                    'value' => $status->value,
                    'label' => $this->statusLabel($status),
                ],
                OrderStatus::cases(),
            ),
        ]);
    }

    private function sanitizeFilters(): void
    {
        if (! array_key_exists($this->type, self::TABS)) {
            $this->type = 'all';
        }

        $validStatuses = array_map(
            static fn (OrderStatus $status): string => $status->value,
            OrderStatus::cases(),
        );

        if ($this->status !== '' && ! in_array($this->status, $validStatuses, true)) {
            $this->status = '';
        }
    }

    private function applyTypeFilter(Builder $query, string $type): Builder
    {
        return match ($type) {
            'marketplace' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'marketplace')
                ->orWhereNull('metadata->source')),
            'boost' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'boost')
                ->orWhereHas('items', fn (Builder $items): Builder => $items->whereNotNull('boost_service_id'))),
            'gift_cards' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'gift_card')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'gift_card')
                    ->orWhereHas('giftCardOrder'))),
            'gifts' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'gift')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'physical_gift')
                    ->orWhereNotNull('gift_id')
                    ->orWhereHas('giftDelivery'))),
            'topups' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'topup')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'topup')
                    ->orWhereHas('topupOrder'))),
            'numbers' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'number_activation')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'number_activation')
                    ->orWhereHas('numberActivations')
                    ->orWhereHas('numberRentals'))),
            'p2p' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'p2p')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'p2p_crypto')
                    ->orWhereHas('p2pOrder'))),
            'proxies' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'proxy')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'proxy')
                    ->orWhereHas('proxyOrder'))),
            'premium' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'premium')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'premium_subscription')
                    ->orWhereHas('premiumOrder'))),
            'websites' => $query->where(fn (Builder $orders): Builder => $orders
                ->whereIn('metadata->source', ['website', 'website_custom_quotation'])
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'website')
                    ->orWhereHas('websiteProject'))),
            'domains' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'domain')
                ->orWhereHas('items', fn (Builder $items): Builder => $items
                    ->where('fulfillment_mode', 'domain')
                    ->orWhereHas('domainOrder'))),
            'freelance' => $query->where(fn (Builder $orders): Builder => $orders
                ->where('metadata->source', 'freelance')
                ->orWhereHas('items', fn (Builder $items): Builder => $items->whereHas('freelanceProject'))),
            default => $query,
        };
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function categoryForItem(OrderItem $item, array $metadata): string
    {
        $source = $metadata['source'] ?? null;

        return match (true) {
            $source === 'boost' || $item->boost_service_id !== null => 'boost',
            $source === 'gift_card' || $item->giftCardOrder !== null || $item->fulfillment_mode === 'gift_card' => 'gift_cards',
            $source === 'gift' || $item->giftDelivery !== null || $item->gift_id !== null || $item->fulfillment_mode === 'physical_gift' => 'gifts',
            $source === 'topup' || $item->topupOrder !== null || $item->fulfillment_mode === 'topup' => 'topups',
            $source === 'number_activation' || $item->numberActivations->isNotEmpty() || $item->numberRentals->isNotEmpty() || $item->fulfillment_mode === 'number_activation' => 'numbers',
            $source === 'p2p' || $item->p2pOrder !== null || $item->fulfillment_mode === 'p2p_crypto' => 'p2p',
            $source === 'proxy' || $item->proxyOrder !== null || $item->fulfillment_mode === 'proxy' => 'proxies',
            $source === 'premium' || $item->premiumOrder !== null || $item->fulfillment_mode === 'premium_subscription' => 'premium',
            in_array($source, ['website', 'website_custom_quotation'], true) || $item->websiteProject !== null || $item->fulfillment_mode === 'website' => 'websites',
            $source === 'domain' || $item->domainOrder !== null || $item->fulfillment_mode === 'domain' => 'domains',
            $source === 'freelance' || $item->freelanceProject !== null => 'freelance',
            default => 'marketplace',
        };
    }

    private function statusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::PendingPayment => __('Awaiting payment'),
            OrderStatus::Paid => __('Paid'),
            OrderStatus::SellerAccepted => __('Accepted by seller'),
            OrderStatus::InProgress => __('In progress'),
            OrderStatus::Delivered => __('Delivered'),
            OrderStatus::AwaitingBuyerConfirmation => __('Awaiting your confirmation'),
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
            OrderStatus::Disputed, OrderStatus::Overdue, OrderStatus::Refunded, OrderStatus::Canceled => 'danger',
            OrderStatus::PendingPayment, OrderStatus::CancellationRequested, OrderStatus::RefundPending, OrderStatus::PartiallyRefunded => 'warning',
            default => 'info',
        };
    }
}
