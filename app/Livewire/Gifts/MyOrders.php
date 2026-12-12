<?php

declare(strict_types=1);

namespace App\Livewire\Gifts;

use App\Enums\GiftDeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Gifts\GiftOrderService;
use App\Services\Marketplace\Checkout\CheckoutException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class MyOrders extends Component
{
    use WithPagination;

    #[Url(except: 'all')]
    public string $filter = 'all';

    #[Locked]
    public ?int $selectedOrderId = null;

    public function mount(?string $selectedReference = null): void
    {
        $this->selectReference($selectedReference);
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'active', 'delivered', 'closed'], true) ? $filter : 'all';
        $this->resetPage();
    }

    public function show(int $orderId): void
    {
        $this->orderQuery()->whereKey($orderId)->firstOrFail();
        $this->selectedOrderId = $this->selectedOrderId === $orderId ? null : $orderId;
    }

    public function closeDetails(): void
    {
        $this->selectedOrderId = null;
    }

    #[On('gift-order-placed')]
    public function refreshAfterPlaced(): void
    {
        $this->resetPage();
        $this->filter = 'all';
    }

    public function cancel(int $orderId, GiftOrderService $orders): void
    {
        $user = $this->user();
        $order = $this->orderQuery()->whereKey($orderId)->first();

        abort_if($order === null, 404);

        try {
            $orders->cancel($user, $orderId);
        } catch (CheckoutException $exception) {
            $this->addError('order', $exception->getMessage());

            return;
        }

        $this->selectedOrderId = $orderId;
        $this->dispatch('toast', type: 'success', message: __('Order cancelled and refunded to your wallet.'));
        $this->dispatch('notifications-updated');
        $this->dispatch('wallet-updated');
    }

    public function render(): View
    {
        $query = $this->orderQuery()->with(['items.giftDelivery']);

        match ($this->filter) {
            'active' => $query->whereHas('items.giftDelivery', fn (Builder $deliveries): Builder => $deliveries
                ->whereIn('status', GiftDeliveryStatus::activeValues())),
            'delivered' => $query->whereHas('items.giftDelivery', fn (Builder $deliveries): Builder => $deliveries
                ->where('status', GiftDeliveryStatus::Delivered->value)),
            'closed' => $query->where(function (Builder $orders): void {
                $orders->whereIn('status', [OrderStatus::Refunded, OrderStatus::Canceled])
                    ->orWhereHas('items.giftDelivery', fn (Builder $deliveries): Builder => $deliveries
                        ->whereIn('status', GiftDeliveryStatus::closedValues()));
            }),
            default => null,
        };

        $selected = $this->selectedOrderId === null
            ? null
            : $this->orderQuery()
                ->with(['items.giftDelivery.events'])
                ->find($this->selectedOrderId);

        return view('livewire.gifts.my-orders', [
            'orders' => $query->latest('id')->paginate(8),
            'selected' => $selected,
            'filter' => in_array($this->filter, ['all', 'active', 'delivered', 'closed'], true) ? $this->filter : 'all',
        ]);
    }

    #[On('show-gift-orders')]
    public function selectReference(?string $reference = null): void
    {
        if ($reference === null || $reference === '') {
            return;
        }

        $orderId = $this->orderQuery()
            ->where('order_number', $reference)
            ->value('id');
        $this->selectedOrderId = $orderId === null ? null : (int) $orderId;
    }

    private function orderQuery(): Builder
    {
        return Order::query()
            ->where('buyer_id', $this->user()->getKey())
            ->where('metadata->source', 'gift')
            ->whereHas('items', fn (Builder $items): Builder => $items
                ->whereNotNull('gift_id')
                ->where('fulfillment_mode', 'physical_gift'));
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
