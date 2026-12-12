<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\OrderReview;
use App\Models\User;
use App\Services\Marketplace\Checkout\CheckoutService;
use App\Services\Marketplace\MarketplaceCatalog;
use App\Support\Marketplace\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MarketplaceController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        if ($request->query('cat') === 'social') {
            return redirect('/services/social');
        }

        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        return $this->page('marketplace.index');
    }

    public function show(Request $request, string $slug, MarketplaceCatalog $catalog, CheckoutService $checkout): Response|RedirectResponse
    {
        if ($redirect = $this->guard($request)) {
            return $redirect;
        }

        $detail = $catalog->detail($slug);
        abort_if($detail === null, 404);

        /** @var Listing $listing */
        $listing = $detail['listing'];
        $user = $request->user();
        $checkoutOpen = $checkout->isOpenForCurrency($listing->currency, $listing->sellerId !== null);
        $related = $catalog->related($listing, (int) setting('catalog.related_count', 4));
        $moreFromSeller = $catalog->moreFromSeller($listing, (int) setting('catalog.related_count', 4));

        $state = match (true) {
            $user !== null && $listing->sellerId !== null && $listing->sellerId === (int) $user->getKey() => 'own',
            $listing->isSoldOut() => 'sold_out',
            ! $checkoutOpen => 'closed',
            $user === null => 'guest',
            default => 'ready',
        };

        $seller = $listing->sellerId === null
            ? null
            : User::query()
                ->with('sellerProfile')
                ->select(['id', 'name', 'avatar'])
                ->find($listing->sellerId);
        $merchant = $seller?->sellerProfile;

        $productReviews = OrderReview::query()
            ->visible()
            ->where('product_id', $listing->id)
            ->where('is_verified_purchase', true)
            ->eligibleForMarketplaceDisplay();

        $ratingCounts = (clone $productReviews)
            ->selectRaw('rating, COUNT(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating');
        $ratingTotal = (int) $ratingCounts->sum();
        $ratingPoints = $ratingCounts->reduce(
            static fn (int $sum, int|string $count, int|string $stars): int => $sum + ((int) $stars * (int) $count),
            0,
        );
        $ratingAverage = $ratingTotal > 0 ? round($ratingPoints / $ratingTotal, 1) : 0.0;
        $ratingBreakdown = collect(range(5, 1))
            ->mapWithKeys(static fn (int $stars): array => [
                $stars => [
                    'percent' => $ratingTotal > 0
                        ? (int) round(((int) $ratingCounts->get($stars, 0) / $ratingTotal) * 100)
                        : 0,
                ],
            ])
            ->all();
        $reviews = (clone $productReviews)
            ->with(['reviewer:id,name', 'order:id,status,cancel_reason'])
            ->select(['id', 'order_id', 'reviewer_id', 'rating', 'comment', 'seller_reply', 'created_at'])
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();
        $reviewerNames = $reviews->mapWithKeys(
            fn (OrderReview $review): array => [$review->reviewer_id => $this->buyerDisplayName($review->reviewer?->name)],
        );

        $favoriteProductIds = $user instanceof User
            ? $user->favoriteProducts()
                ->whereKey(collect([$listing->id])
                    ->merge($related->pluck('id'))
                    ->merge($moreFromSeller->pluck('id'))
                    ->unique()
                    ->values())
                ->pluck('products.id')
                ->map(static fn (int|string $id): int => (int) $id)
                ->all()
            : [];

        return $this->page('marketplace.show', [
            ...$detail,
            'state' => $state,
            'autoOpen' => $state === 'ready' && $request->boolean('buy'),
            'related' => $related,
            'moreFromSeller' => $moreFromSeller,
            'seller' => $seller,
            'merchant' => $merchant,
            'ratingAverage' => $ratingAverage,
            'ratingTotal' => $ratingTotal,
            'ratingBreakdown' => $ratingBreakdown,
            'reviews' => $reviews,
            'reviewerNames' => $reviewerNames,
            'favoriteProductIds' => $favoriteProductIds,
        ]);
    }

    /** Guests who press "Sign in to buy": fixed return address (never user-supplied), then login. */
    public function signIn(Request $request, string $slug, MarketplaceCatalog $catalog): RedirectResponse
    {
        abort_if($catalog->detail($slug) === null, 404);

        if ($request->user() !== null) {
            return redirect()->route('marketplace.show', ['slug' => $slug, 'buy' => 1]);
        }

        $request->session()->put('url.intended', route('marketplace.show', ['slug' => $slug, 'buy' => 1]));

        return redirect()->route('login');
    }

    private function guard(Request $request): ?RedirectResponse
    {
        abort_unless(setting_bool('services.marketplace_listings.enabled', true), 404);

        if ($request->user() === null && ! setting_bool('catalog.public_browsing', true)) {
            return redirect()->guest(route('login'));
        }

        return null;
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

        $lastName = $parts[array_key_last($parts)];

        return $parts[0].' '.mb_substr($lastName, 0, 1).'.';
    }

    /** Pages show account details in the header, so they must never be stored by a shared cache. */
    private function page(string $view, array $data = []): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'private, no-cache, must-revalidate',
            'Vary' => 'Cookie',
        ]);
    }
}
