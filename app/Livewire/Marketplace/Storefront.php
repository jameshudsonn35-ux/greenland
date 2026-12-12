<?php

namespace App\Livewire\Marketplace;

use App\Enums\MarketplaceConversationStatus;
use App\Enums\OrderStatus;
use App\Models\MarketplaceConversation;
use App\Models\OrderReview;
use App\Models\SellerFollow;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\Marketplace\MarketplaceCatalog;
use App\Support\Marketplace\BrowseFilters;
use App\Support\Marketplace\MarketplaceMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Storefront extends Component
{
    use WithPagination;

    private const TABS = ['listings', 'reviews', 'about'];

    private const SORTS = ['featured', 'new', 'popular', 'low', 'high'];

    public SellerProfile $merchant;

    #[Url(as: 'tab', except: 'listings', history: true)]
    public string $tab = 'listings';

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'category', except: '', history: true)]
    public string $category = '';

    #[Url(as: 'sort', except: 'featured', history: true)]
    public string $sort = 'featured';

    public function mount(SellerProfile $merchant): void
    {
        $this->merchant = $merchant;
        $this->sanitizeState();
    }

    public function updated(string $property): void
    {
        match ($property) {
            'search' => $this->search = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)), 0, (int) config('marketplace.search.max_length', 60)),
            'category' => $this->category = $this->validCategory($this->category),
            'sort' => $this->sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'featured',
            'tab' => $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'listings',
            default => null,
        };

        if (in_array($property, ['search', 'category', 'sort', 'tab'], true)) {
            $this->resetPage();
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, self::TABS, true), 404);

        $this->tab = $tab;
        $this->resetPage();
    }

    public function setCategory(string $category = ''): void
    {
        $this->category = $this->validCategory($category);
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'category']);
        $this->resetPage();
    }

    public function toggleFollow(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $merchant = $this->activeMerchant();
        abort_if((int) $user->getKey() === (int) $merchant->user_id, 404);

        DB::transaction(function () use ($merchant, $user): void {
            $lockedMerchant = SellerProfile::query()
                ->whereKey($merchant->getKey())
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $follow = SellerFollow::query()
                ->where('user_id', $user->getKey())
                ->where('seller_profile_id', $lockedMerchant->getKey())
                ->lockForUpdate()
                ->first();

            if ($follow !== null) {
                $follow->delete();

                return;
            }

            SellerFollow::query()->create([
                'user_id' => $user->getKey(),
                'seller_profile_id' => $lockedMerchant->getKey(),
            ]);
        }, attempts: 3);
    }

    public function messageSeller(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        $merchant = $this->activeMerchant();
        abort_if((int) $user->getKey() === (int) $merchant->user_id, 404);

        $seller = $merchant->user;
        abort_unless($seller instanceof User, 404);

        if ($user->isBlockedFrom($seller)) {
            $this->addError('message', __('You cannot message this seller.'));

            return;
        }

        $conversation = DB::transaction(function () use ($merchant, $seller, $user): MarketplaceConversation {
            $lockedMerchant = SellerProfile::query()
                ->whereKey($merchant->getKey())
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $conversation = MarketplaceConversation::query()
                ->whereNull('order_id')
                ->where('status', MarketplaceConversationStatus::Active->value)
                ->where(function (Builder $participants) use ($seller, $user): void {
                    $participants
                        ->where(fn (Builder $pair): Builder => $pair
                            ->where('buyer_id', $user->getKey())
                            ->where('seller_id', $seller->getKey()))
                        ->orWhere(fn (Builder $pair): Builder => $pair
                            ->where('buyer_id', $seller->getKey())
                            ->where('seller_id', $user->getKey()));
                })
                ->orderByDesc('id')
                ->first();

            if ($conversation !== null) {
                return $conversation;
            }

            return MarketplaceConversation::query()->create([
                'buyer_id' => $user->getKey(),
                'seller_id' => $lockedMerchant->user_id,
            ]);
        }, attempts: 3);

        $this->redirect(route('messages', ['thread' => 'c:'.$conversation->public_id]), navigate: true);
    }

    public function render(): View
    {
        abort_if(auth()->guest() && ! setting_bool('catalog.public_browsing', true), 403);

        $merchant = $this->merchant->loadMissing('user:id,name,avatar');
        $viewer = auth()->user();
        $isOwner = $viewer instanceof User && (int) $viewer->getKey() === (int) $merchant->user_id;
        $isLive = $merchant->status === 'active';

        abort_unless($isLive || $isOwner, 404);
        abort_unless($merchant->user instanceof User, 404);

        $catalog = app(MarketplaceCatalog::class);
        $categories = $catalog->sellerCategories((int) $merchant->user_id);
        $listingCount = array_sum(array_column($categories, 'count'));
        $filters = $this->listingFilters();
        $listings = $this->tab === 'listings'
            ? $catalog->sellerListings(
                (int) $merchant->user_id,
                $filters,
                (int) setting('catalog.listings_per_page', 24),
                $this->getPage(),
            )
            : null;
        $reviewsQuery = $this->reviewsQuery($merchant);
        $reviewCount = (clone $reviewsQuery)->count();
        $ratingAverage = $reviewCount > 0 ? round((float) (clone $reviewsQuery)->avg('rating'), 1) : null;
        $reviews = $this->tab === 'reviews'
            ? $reviewsQuery
                ->with(['reviewer:id,name', 'order:id,status'])
                ->select(['id', 'order_id', 'reviewer_id', 'rating', 'comment', 'seller_reply', 'created_at'])
                ->latest('created_at')
                ->latest('id')
                ->paginate(max(1, min(20, (int) setting('catalog.reviews_per_page', 10))))
                ->through(fn (OrderReview $review): array => [
                    'id' => $review->getKey(),
                    'reviewer' => $this->buyerDisplayName($review->reviewer?->name),
                    'rating' => (int) $review->rating,
                    'comment' => $review->comment,
                    'reply' => $review->seller_reply,
                    'canceled_order' => $review->order?->status === OrderStatus::Refunded,
                    'created_at' => $review->created_at,
                ])
            : null;

        $completedOrders = (int) $merchant->completed_orders_count;
        $cancelledOrders = (int) $merchant->cancelled_orders_count;
        $totalOrders = $completedOrders + $cancelledOrders;
        $successRate = $totalOrders > 0 ? (int) round(($completedOrders / $totalOrders) * 100) : null;
        $followerCount = $merchant->sellerFollows()->count();
        $following = $viewer instanceof User
            && $merchant->sellerFollows()->where('user_id', $viewer->getKey())->exists();
        $favoriteProductIds = $viewer instanceof User && $listings !== null
            ? $viewer->favoriteProducts()
                ->whereKey($listings->getCollection()->pluck('id'))
                ->pluck('products.id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all()
            : [];
        $accent = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $merchant->color) === 1
            ? $merchant->color
            : '#16a34a';
        $display = $merchant->display;
        $tabs = [
            'listings' => __('Listings').' ('.number_format($listingCount).')',
            'reviews' => __('Reviews').' ('.number_format($reviewCount).')',
            'about' => __('About'),
        ];
        $headerStats = [
            [__('Orders completed'), number_format($completedOrders)],
            [__('Rating'), $reviewCount > 0 ? number_format((float) $ratingAverage, 1).'★' : '—'],
            [__('Success rate'), $successRate === null ? '—' : $successRate.'%'],
            [__('Followers'), number_format($followerCount)],
        ];

        return view('livewire.marketplace.storefront', [
            'accent' => $accent,
            'categories' => $categories,
            'cover' => MarketplaceMedia::url($merchant->banner_image),
            'display' => $display,
            'favoriteProductIds' => $favoriteProductIds,
            'following' => $following,
            'headerStats' => $headerStats,
            'isLive' => $isLive,
            'isOwner' => $isOwner,
            'listings' => $listings,
            'listingCount' => $listingCount,
            'ratingAverage' => $ratingAverage,
            'reviewCount' => $reviewCount,
            'reviews' => $reviews,
            'searchActive' => $filters->search !== '' || $filters->category !== null,
            'sorts' => [
                'featured' => __('Featured first'),
                'new' => __('Newest'),
                'popular' => __('Most sold'),
                'low' => __('Price: low to high'),
                'high' => __('Price: high to low'),
            ],
            'successRate' => $successRate,
            'tabs' => $tabs,
            'viewer' => $viewer,
        ]);
    }

    private function activeMerchant(): SellerProfile
    {
        return SellerProfile::query()
            ->with('user:id,name,avatar')
            ->whereKey($this->merchant->getKey())
            ->where('status', 'active')
            ->firstOrFail();
    }

    private function listingFilters(): BrowseFilters
    {
        $sort = match ($this->sort) {
            'new' => 'newest',
            'popular' => 'selling',
            'low' => 'price_asc',
            'high' => 'price_desc',
            default => 'recommended',
        };

        return BrowseFilters::sanitize([
            'search' => $this->search,
            'category' => $this->category !== '' ? $this->category : null,
            'sort' => $sort,
        ], 'recommended', (int) setting('catalog.search_min_length', 2));
    }

    private function reviewsQuery(SellerProfile $merchant): Builder
    {
        return OrderReview::query()
            ->visible()
            ->where('seller_id', $merchant->user_id)
            ->where('is_verified_purchase', true)
            ->eligibleForMarketplaceDisplay();
    }

    private function buyerDisplayName(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return __('Buyer');
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        return $parts[0].' '.mb_substr($parts[array_key_last($parts)], 0, 1).'.';
    }

    private function sanitizeState(): void
    {
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'listings';
        $this->sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'featured';
        $this->category = $this->validCategory($this->category);
        $this->search = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)), 0, (int) config('marketplace.search.max_length', 60));
    }

    private function validCategory(string $category): string
    {
        return preg_match('/^[a-z0-9][a-z0-9-]{0,120}$/', $category) === 1 ? $category : '';
    }
}
