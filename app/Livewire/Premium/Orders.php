<?php

declare(strict_types=1);

namespace App\Livewire\Premium;

use App\Enums\PremiumOrderStatus;
use App\Models\Country;
use App\Models\PremiumOrder;
use App\Models\User;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Premium\PremiumOrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

final class Orders extends Component
{
    use WithPagination;

    public string $filter = 'all';

    #[Locked]
    public ?int $selectedOrderId = null;

    public function mount(?string $selectedReference = null): void
    {
        $this->selectReference($selectedReference);
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'active', 'completed', 'closed'], true) ? $filter : 'all';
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

    #[On('show-premium-orders')]
    public function selectReference(?string $reference = null): void
    {
        if ($reference === null || $reference === '') {
            return;
        }

        $this->selectedOrderId = $this->orderQuery()
            ->whereHas('orderItem.order', fn (Builder $query): Builder => $query->where('order_number', $reference))
            ->value('id');
    }

    public function cancel(int $orderId, PremiumOrderService $orders): void
    {
        $user = $this->user();

        try {
            $orders->cancel($user, $orderId);
        } catch (CheckoutException $exception) {
            $this->addError('order', $exception->getMessage());

            return;
        }

        $this->selectedOrderId = $orderId;
        $this->dispatch('toast', type: 'success', message: config('premium.copy.canceled_toast'));
        $this->dispatch('notifications-updated');
        $this->dispatch('wallet-updated');
    }

    public function render(): View
    {
        $orders = $this->orderQuery()
            ->with([
                'plan.service.category',
                'orderItem.order:id,order_number,total,currency_code,buyer_id',
            ])
            ->when($this->filter === 'active', fn (Builder $query): Builder => $query->active())
            ->when($this->filter === 'completed', fn (Builder $query): Builder => $query->where('status', PremiumOrderStatus::Completed))
            ->when($this->filter === 'closed', fn (Builder $query): Builder => $query->whereIn('status', [
                PremiumOrderStatus::Failed,
                PremiumOrderStatus::Canceled,
            ]))
            ->latest('id')
            ->paginate(10);

        $selected = $this->selectedOrderId
            ? $this->orderQuery()
                ->with([
                    'plan.service.category',
                    'orderItem.order:id,order_number,total,currency_code,buyer_id',
                    'events' => fn (Builder $query): Builder => $query->where('is_customer_visible', true),
                ])
                ->find($this->selectedOrderId)
            : null;

        $regionName = $selected?->region_code
            ? Country::query()->where('iso2', strtoupper($selected->region_code))->value('name')
            : null;

        return view('livewire.premium.orders', [
            'orders' => $orders,
            'selected' => $selected,
            'regionName' => $regionName,
            'copy' => config('premium.copy.orders'),
        ]);
    }

    private function orderQuery(): Builder
    {
        return PremiumOrder::query()
            ->whereHas('orderItem.order', fn (Builder $query): Builder => $query->where('buyer_id', $this->user()->getKey()));
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
