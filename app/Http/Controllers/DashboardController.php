<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Announcement;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\Marketplace\MarketplaceCatalog;
use App\Support\Marketplace\BrowseFilters;
use App\Support\Marketplace\Listing;
use App\Support\Marketplace\MoneyFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, MarketplaceCatalog $catalog): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $orders = Order::query()->whereBelongsTo($user, 'buyer');
        $marketplaceEnabled = setting_bool('services.marketplace_listings.enabled', true);
        $recommendations = $marketplaceEnabled
            ? $catalog->browse(BrowseFilters::sanitize(['sort' => 'selling']), 3, 1)
                ->getCollection()
                ->values()
            : collect();
        $categories = $marketplaceEnabled
            ? collect($catalog->categoryTree())->take(6)->values()
            : collect();
        $recommendationIds = $recommendations
            ->map(static fn (Listing $listing): int => $listing->id)
            ->all();
        $favoriteProductIds = $recommendationIds === []
            ? []
            : $user->favoriteProducts()
                ->whereKey($recommendationIds)
                ->pluck('products.id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();

        $recentOrders = (clone $orders)
            ->with(['items:id,order_id,title_snapshot'])
            ->withCount('items')
            ->latest('created_at')
            ->limit(4)
            ->get(['id', 'uuid', 'order_number', 'status', 'total', 'currency_code', 'created_at'])
            ->map(static fn (Order $order): array => [
                'id' => (int) $order->getKey(),
                'uuid' => (string) $order->uuid,
                'number' => $order->order_number,
                'title' => $order->items->first()?->title_snapshot ?? __('Marketplace order'),
                'items_count' => (int) $order->items_count,
                'status' => Str::headline($order->status->value),
                'status_tone' => match ($order->status) {
                    OrderStatus::Completed, OrderStatus::Delivered => 'success',
                    OrderStatus::Paid, OrderStatus::SellerAccepted, OrderStatus::InProgress => 'info',
                    OrderStatus::PendingPayment,
                    OrderStatus::AwaitingBuyerConfirmation,
                    OrderStatus::CancellationRequested,
                    OrderStatus::RefundPending,
                    OrderStatus::PartiallyRefunded => 'warning',
                    OrderStatus::Disputed, OrderStatus::Overdue => 'danger',
                    OrderStatus::Refunded, OrderStatus::Canceled => 'muted',
                },
                'total' => MoneyFormatter::format($order->total, $order->currency_code),
                'created_at' => $order->created_at,
            ]);

        $quickActions = collect([
            ['label' => __('Add funds'), 'route' => 'wallet.deposit.index', 'icon' => 'service/wallet.png'],
            ['label' => __('Explore services'), 'route' => 'services', 'icon' => 'service/store.png'],
            ['label' => __('Get a number'), 'route' => 'numbers.index', 'icon' => 'service/smartphone.png'],
            ['label' => __('Airtime & data'), 'route' => 'topups.index', 'icon' => 'service/smartphone-charging.png'],
            ['label' => __('Gift cards'), 'route' => 'giftcards', 'icon' => 'service/gift-card.png'],
            ['label' => __('Social boost'), 'route' => 'boost.new', 'icon' => 'service/rocket.png'],
            ['label' => __('P2P crypto'), 'route' => 'p2p.market', 'icon' => 'service/exchange.png'],
            ['label' => __('My orders'), 'route' => 'orders', 'icon' => 'service/order.png'],
            ['label' => __('Saved services'), 'route' => 'saved', 'icon' => 'service/bookmark.png'],
            ['label' => __('Messages'), 'route' => 'messages', 'icon' => 'service/message.png'],
            ['label' => __('Refer & earn'), 'route' => 'referral', 'icon' => 'service/gift.png'],
            ['label' => __('Get support'), 'route' => 'support.index', 'icon' => 'service/support.png'],
        ])->map(static fn (array $action): array => [
            ...$action,
            'url' => saferoute($action['route']),
        ])->filter(static fn (array $action): bool => $action['url'] !== '#')->values();

        $firstName = Str::of($user->name)->trim()->before(' ')->toString();
        $announcement = Announcement::visibleTo($user)->first();
        $announcementUrl = null;
        $announcementLinkIsInternal = false;

        if ($announcement !== null) {
            $candidateUrl = trim((string) $announcement->cta_url);
            $scheme = strtolower((string) parse_url($candidateUrl, PHP_URL_SCHEME));
            $announcementLinkIsInternal = str_starts_with($candidateUrl, '/')
                && ! str_starts_with($candidateUrl, '//');

            if ($announcementLinkIsInternal || in_array($scheme, ['http', 'https'], true)) {
                $announcementUrl = $candidateUrl;
            }
        }

        $topMerchants = SellerProfile::query()
            ->with('user:id,name,avatar')
            ->where('status', 'active')
            ->whereHas('user', static fn (Builder $query): Builder => $query->where('is_seller', true))
            ->orderByDesc('avg_rating')
            ->orderByDesc('reviews_count')
            ->orderByDesc('completed_orders_count')
            ->limit(4)
            ->get([
                'id',
                'user_id',
                'store_name',
                'slug',
                'country_code',
                'is_verified',
                'avg_rating',
                'reviews_count',
                'completed_orders_count',
            ]);

        $onboardingUrl = saferoute('seller.onboarding');
        $showMerchantCta = ! $user->is_seller
            && setting_bool('feature_merchant_signup', true)
            && $onboardingUrl !== '#';

        return view('dashboard', [
            'user' => $user,
            'firstName' => $firstName,
            'quickActions' => $quickActions,
            'recentOrders' => $recentOrders,
            'categories' => $categories,
            'recommendations' => $recommendations,
            'favoriteProductIds' => $favoriteProductIds,
            'announcement' => $announcement,
            'announcementUrl' => $announcementUrl,
            'announcementLinkIsInternal' => $announcementLinkIsInternal,
            'topMerchants' => $topMerchants,
            'showMerchantCta' => $showMerchantCta,
            'onboardingUrl' => $onboardingUrl,
        ]);
    }
}
