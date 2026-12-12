<?php

namespace App\Livewire\Business;

use App\Enums\OrderStatus;
use App\Enums\ServiceType;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Business overview'])]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $subscription = $user->activeSellerSubscription();
        $profile = $user->sellerProfile()->first();
        abort_unless($subscription !== null && $profile instanceof SellerProfile, 403);

        $attentionStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::SellerAccepted->value,
            OrderStatus::InProgress->value,
            OrderStatus::Disputed->value,
            OrderStatus::Overdue->value,
            OrderStatus::CancellationRequested->value,
            OrderStatus::RefundPending->value,
            OrderStatus::PartiallyRefunded->value,
        ];

        $businessProducts = fn (): HasMany => $profile->products()
            ->whereDoesntHave('category', fn (Builder $category): Builder => $category
                ->where('service_type', ServiceType::Freelance->value));
        $businessOrders = fn (): Builder => Order::query()->forMarketplaceSeller($user);

        return view('livewire.business.dashboard', [
            'firstName' => str($user->name)->before(' ')->toString(),
            'profile' => $profile,
            'subscription' => $subscription->load('plan'),
            'activeListingsCount' => $businessProducts()->where('status', 'active')->count(),
            'totalListingsCount' => $businessProducts()->count(),
            'ordersNeedingActionCount' => $businessOrders()->whereIn('status', $attentionStatuses)->count(),
            'recentOrders' => $businessOrders()
                ->with('buyer:id,name')
                ->latest('created_at')
                ->limit(5)
                ->get(['id', 'uuid', 'order_number', 'buyer_id', 'currency_code', 'total', 'status', 'created_at']),
            'topProducts' => $businessProducts()
                ->orderByDesc('sales_count')
                ->orderByDesc('views_count')
                ->limit(4)
                ->get(['id', 'title', 'price', 'currency_code', 'status', 'sales_count', 'views_count']),
        ]);
    }
}
