<?php

namespace App\Livewire\Business;

use App\Enums\GiftCardOfferType;
use App\Enums\OrderStatus;
use App\Enums\P2pOrderStatus;
use App\Enums\ServiceType;
use App\Models\GiftCardOffer;
use App\Models\GiftCardOrder;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\P2pAd;
use App\Models\P2pOrder;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Business analytics'])]
final class Analytics extends Component
{
    private const PERIODS = ['7', '30', '90'];

    #[Url(except: '30')]
    public string $period = '30';

    #[Url(as: 'currency', except: '')]
    public string $currency = '';

    public function mount(): void
    {
        $seller = $this->currentSeller();
        $this->sanitizeFilters($seller);
    }

    public function updatedPeriod(string $value): void
    {
        $this->period = in_array($value, self::PERIODS, true) ? $value : '30';
    }

    public function updatedCurrency(string $value): void
    {
        $seller = $this->currentSeller();
        $this->currency = $value;
        $this->sanitizeCurrency($seller);
    }

    public function render(): View
    {
        $seller = $this->currentSeller();
        $this->sanitizeFilters($seller);

        /** @var SellerProfile $profile */
        $profile = $seller->sellerProfile()->firstOrFail();
        $days = (int) $this->period;
        $periodStart = now()->subDays($days - 1)->startOfDay();
        $periodEnd = now()->endOfDay();
        $previousStart = $periodStart->copy()->subDays($days);
        $previousEnd = $periodStart->copy()->subSecond();
        $orders = $this->marketplaceOrders($seller);

        $periodOrders = (clone $orders)->whereBetween('created_at', [$periodStart, $periodEnd]);
        $statusCounts = (clone $periodOrders)
            ->toBase()
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $completedOrders = (clone $orders)
            ->where('status', OrderStatus::Completed->value)
            ->whereBetween('completed_at', [$periodStart, $periodEnd]);
        $completedStats = (clone $completedOrders)
            ->toBase()
            ->selectRaw('COUNT(*) as completed_count, COALESCE(SUM(seller_net), 0) as seller_net, COALESCE(AVG(seller_gross), 0) as average_order_value')
            ->first();

        $previousStats = (clone $orders)
            ->where('status', OrderStatus::Completed->value)
            ->whereBetween('completed_at', [$previousStart, $previousEnd])
            ->toBase()
            ->selectRaw('COALESCE(SUM(seller_net), 0) as seller_net')
            ->first();

        $trendRows = (clone $completedOrders)
            ->toBase()
            ->selectRaw('DATE(completed_at) as sales_date, COALESCE(SUM(seller_net), 0) as seller_net, COUNT(*) as order_count')
            ->groupByRaw('DATE(completed_at)')
            ->orderBy('sales_date')
            ->get();

        $businessProducts = $this->businessProducts($seller);
        $productStats = (clone $businessProducts)
            ->toBase()
            ->selectRaw("COUNT(*) as total_count, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count, COALESCE(SUM(views_count), 0) as views_count, COALESCE(SUM(sales_count), 0) as sales_count")
            ->first();

        $reviews = OrderReview::query()
            ->visible()
            ->where('seller_id', $seller->getKey())
            ->where('is_verified_purchase', true)
            ->eligibleForMarketplaceDisplay()
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->where(function (Builder $query): void {
                $query->whereNull('service_type')
                    ->orWhere('service_type', '!=', ServiceType::Freelance->value);
            })
            ->whereHas('order', fn (Builder $query): Builder => $query->forMarketplaceSeller($seller));
        $reviewStats = (clone $reviews)
            ->toBase()
            ->selectRaw('COUNT(*) as review_count, COALESCE(AVG(rating), 0) as average_rating')
            ->first();

        $storyViews = StoryView::query()
            ->whereHas('story', fn (Builder $query): Builder => $query->where('user_id', $seller->getKey()))
            ->whereBetween('viewed_at', [$periodStart, $periodEnd])
            ->count();

        $activeGiftCardOffers = GiftCardOffer::query()
            ->where('user_id', $seller->getKey())
            ->where('type', GiftCardOfferType::Sell->value)
            ->where('status', 'active');

        $giftCardOrders = GiftCardOrder::query()
            ->whereHas('order', function (Builder $orders) use ($seller, $periodStart, $periodEnd): void {
                $orders->where('orders.seller_id', $seller->getKey())
                    ->where('orders.status', OrderStatus::Completed->value)
                    ->where('orders.metadata->source', 'gift_card')
                    ->whereBetween('orders.completed_at', [$periodStart, $periodEnd]);
            })
            ->count();

        $giftCardRevenueByCurrency = Order::query()
            ->where('seller_id', $seller->getKey())
            ->where('status', OrderStatus::Completed->value)
            ->where('metadata->source', 'gift_card')
            ->whereHas('items.giftCardOrder')
            ->whereBetween('completed_at', [$periodStart, $periodEnd])
            ->selectRaw('currency_code, COALESCE(SUM(seller_net), 0) as seller_net')
            ->groupBy('currency_code')
            ->orderBy('currency_code')
            ->get();

        $activeP2pAds = P2pAd::query()
            ->active()
            ->where('user_id', $seller->getKey());
        $p2pTradeVolumes = P2pOrder::query()
            ->where('merchant_id', $seller->getKey())
            ->where('status', P2pOrderStatus::Completed->value)
            ->whereBetween('completed_at', [$periodStart, $periodEnd])
            ->selectRaw('fiat_currency, COALESCE(SUM(fiat_amount), 0) as fiat_volume, COUNT(*) as trade_count')
            ->groupBy('fiat_currency')
            ->orderBy('fiat_currency')
            ->get();

        $trend = $this->buildTrend($trendRows, $periodStart, $days);

        return view('livewire.business.analytics', [
            'profile' => $profile,
            'days' => $days,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'availableCurrencies' => $this->availableCurrencies($seller),
            'netRevenue' => (string) $completedStats->seller_net,
            'completedOrderCount' => (int) $completedStats->completed_count,
            'ordersPlaced' => (int) $statusCounts->sum(),
            'averageOrderValue' => (string) $completedStats->average_order_value,
            'revenueChange' => $this->percentageChange(
                (float) $completedStats->seller_net,
                (float) $previousStats->seller_net,
            ),
            'statusCounts' => $statusCounts,
            'activeListingCount' => (int) $productStats->active_count,
            'totalListingCount' => (int) $productStats->total_count,
            'listingViews' => (int) $productStats->views_count,
            'topProducts' => (clone $businessProducts)
                ->orderByDesc('sales_count')
                ->orderByDesc('views_count')
                ->limit(5)
                ->get(['id', 'title', 'price', 'currency_code', 'status', 'sales_count', 'views_count']),
            'reviewCount' => (int) $reviewStats->review_count,
            'averageRating' => round((float) $reviewStats->average_rating, 1),
            'followerCount' => $profile->followers()->count(),
            'newFollowers' => $profile->sellerFollows()
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->count(),
            'storyCount' => Story::query()
                ->where('user_id', $seller->getKey())
                ->whereBetween('published_at', [$periodStart, $periodEnd])
                ->count(),
            'storyViews' => $storyViews,
            'topStories' => Story::query()
                ->where('user_id', $seller->getKey())
                ->whereBetween('published_at', [$periodStart, $periodEnd])
                ->withCount([
                    'storyViews as period_views_count' => fn (Builder $query): Builder => $query
                        ->whereBetween('viewed_at', [$periodStart, $periodEnd]),
                ])
                ->orderByDesc('period_views_count')
                ->limit(4)
                ->get(['id', 'caption', 'published_at']),
            'giftCardOfferCount' => $activeGiftCardOffers->count(),
            'giftCardOfferViews' => (int) (clone $activeGiftCardOffers)->sum('views_count'),
            'giftCardOrderCount' => $giftCardOrders,
            'giftCardRevenueByCurrency' => $giftCardRevenueByCurrency,
            'p2pAdCount' => $activeP2pAds->count(),
            'p2pTradeCount' => (int) $p2pTradeVolumes->sum('trade_count'),
            'p2pTradeVolumes' => $p2pTradeVolumes,
            'recentOrders' => (clone $periodOrders)
                ->with('buyer:id,name')
                ->latest('created_at')
                ->limit(5)
                ->get(['id', 'uuid', 'order_number', 'buyer_id', 'currency_code', 'total', 'status', 'created_at']),
            'trend' => $trend,
            'trendPeak' => max(1, (float) collect($trend)->max('seller_net')),
        ]);
    }

    private function marketplaceOrders(User $seller, bool $filterCurrency = true): Builder
    {
        $query = Order::query()->forMarketplaceSeller($seller);

        if ($filterCurrency && $this->currency !== '') {
            $query->where('currency_code', $this->currency);
        }

        return $query;
    }

    private function businessProducts(User $seller): Builder
    {
        $excludedTypes = array_values(array_filter(
            (array) setting('catalog.excluded_service_types', [ServiceType::Freelance->value]),
            'is_string',
        ));

        return Product::query()
            ->where('seller_id', $seller->getKey())
            ->when($excludedTypes !== [], fn (Builder $query): Builder => $query
                ->whereDoesntHave('category', fn (Builder $category): Builder => $category
                    ->whereIn('service_type', $excludedTypes)));
    }

    private function availableCurrencies(User $seller): Collection
    {
        return $this->marketplaceOrders($seller, false)
            ->reorder()
            ->select('currency_code')
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code');
    }

    private function buildTrend(Collection $rows, CarbonInterface $start, int $days): array
    {
        $bucketSize = $days === 90 ? 7 : 1;
        $bucketCount = (int) ceil($days / $bucketSize);
        $trend = [];

        for ($index = 0; $index < $bucketCount; $index++) {
            $bucketStart = $start->copy()->addDays($index * $bucketSize);
            $trend[] = [
                'label' => $bucketStart->format('M j'),
                'seller_net' => 0.0,
                'order_count' => 0,
            ];
        }

        foreach ($rows as $row) {
            $offset = (int) $start->diffInDays(Carbon::parse($row->sales_date));
            $bucketIndex = min($bucketCount - 1, intdiv($offset, $bucketSize));
            $trend[$bucketIndex]['seller_net'] += (float) $row->seller_net;
            $trend[$bucketIndex]['order_count'] += (int) $row->order_count;
        }

        return $trend;
    }

    private function percentageChange(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function sanitizeFilters(User $seller): void
    {
        if (! in_array($this->period, self::PERIODS, true)) {
            $this->period = '30';
        }

        $this->sanitizeCurrency($seller);
    }

    private function sanitizeCurrency(User $seller): void
    {
        if (! $this->availableCurrencies($seller)->contains($this->currency)) {
            $this->currency = (string) $this->marketplaceOrders($seller, false)
                ->reorder()
                ->latest('created_at')
                ->latest('id')
                ->value('currency_code');
        }
    }

    private function currentSeller(): User
    {
        $seller = auth()->user();

        abort_unless($seller instanceof User, 403);
        abort_unless($seller->activeSellerSubscription() !== null && $seller->sellerProfile()->exists(), 403);

        return $seller;
    }
}
