<?php

namespace App\Livewire\Business;

use App\Enums\OrderStatus;
use App\Models\OrderReview;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Customer reviews'])]
final class Reviews extends Component
{
    use WithPagination;

    private const RATINGS = ['all', '1', '2', '3', '4', '5'];

    private const REPLY_STATUSES = ['all', 'pending', 'replied'];

    private const SORTS = ['newest', 'oldest', 'highest', 'lowest'];

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(except: 'all', history: true)]
    public string $rating = 'all';

    #[Url(as: 'reply', except: 'all', history: true)]
    public string $replyStatus = 'all';

    #[Url(except: 'newest', history: true)]
    public string $sort = 'newest';

    public ?int $editingReviewId = null;

    public string $replyText = '';

    public function mount(): void
    {
        $this->currentSeller();
        $this->sanitizeFilters();
    }

    public function updated(string $property): void
    {
        $this->sanitizeFilters();

        if (in_array($property, ['search', 'rating', 'replyStatus', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function filterReplyStatus(string $status): void
    {
        $this->replyStatus = in_array($status, self::REPLY_STATUSES, true) ? $status : 'all';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->rating = 'all';
        $this->replyStatus = 'all';
        $this->sort = 'newest';
        $this->resetPage();
    }

    public function startReply(int $reviewId): void
    {
        $review = $this->sellerReviews($this->currentSeller())
            ->whereKey($reviewId)
            ->firstOrFail();

        $this->resetValidation('replyText');
        $this->editingReviewId = (int) $review->getKey();
        $this->replyText = (string) $review->seller_reply;
    }

    public function cancelReply(): void
    {
        $this->editingReviewId = null;
        $this->replyText = '';
        $this->resetValidation('replyText');
    }

    public function saveReply(): void
    {
        $seller = $this->currentSeller();
        abort_unless($this->editingReviewId !== null, 404);

        $this->replyText = trim($this->replyText);
        $validated = $this->validate(
            ['replyText' => ['required', 'string', 'max:1000']],
            ['replyText.required' => __('Write a response before publishing.')],
            ['replyText' => __('response')],
        );

        $review = $this->sellerReviews($seller)
            ->whereKey($this->editingReviewId)
            ->firstOrFail();

        $review->seller_reply = $validated['replyText'];
        $review->replied_at = now();
        $review->save();

        $this->cancelReply();
        $this->dispatch('toast', type: 'success', message: __('Your reply has been saved.'));
    }

    public function render(): View
    {
        $seller = $this->currentSeller();
        $baseQuery = $this->sellerReviews($seller);

        $ratingSummary = (clone $baseQuery)
            ->selectRaw(
                'rating, COUNT(*) as review_count, SUM(CASE WHEN seller_reply IS NOT NULL AND TRIM(seller_reply) <> ? THEN 1 ELSE 0 END) as replied_count',
                [''],
            )
            ->groupBy('rating')
            ->get();

        $totalReviewCount = (int) $ratingSummary->sum('review_count');
        $repliedCount = (int) $ratingSummary->sum('replied_count');
        $ratingPoints = (int) $ratingSummary->sum(
            static fn (OrderReview $review): int => (int) $review->rating * (int) $review->review_count,
        );
        $averageRating = $totalReviewCount > 0
            ? round($ratingPoints / $totalReviewCount, 1)
            : 0.0;
        $ratingCounts = $ratingSummary->mapWithKeys(
            static fn (OrderReview $review): array => [(int) $review->rating => (int) $review->review_count],
        );

        $query = clone $baseQuery;

        if ($this->rating !== 'all') {
            $query->where('rating', (int) $this->rating);
        }

        if ($this->replyStatus === 'replied') {
            $query->whereRaw('TRIM(seller_reply) <> ?', ['']);
        } elseif ($this->replyStatus === 'pending') {
            $query->where(fn (Builder $reviews): Builder => $reviews
                ->whereNull('seller_reply')
                ->orWhereRaw('TRIM(seller_reply) = ?', ['']));
        }

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(fn (Builder $reviews): Builder => $reviews
                ->where('comment', 'like', '%'.$search.'%')
                ->orWhereHas('reviewer', fn (Builder $reviewer): Builder => $reviewer
                    ->where('name', 'like', '%'.$search.'%'))
                ->orWhereHas('product', fn (Builder $product): Builder => $product
                    ->where('title', 'like', '%'.$search.'%'))
                ->orWhereHas('order', fn (Builder $order): Builder => $order
                    ->where('order_number', 'like', '%'.$search.'%')));
        }

        match ($this->sort) {
            'oldest' => $query->oldest('created_at')->oldest('id'),
            'highest' => $query->orderByDesc('rating')->latest('created_at')->latest('id'),
            'lowest' => $query->orderBy('rating')->latest('created_at')->latest('id'),
            default => $query->latest('created_at')->latest('id'),
        };

        $profile = $seller->sellerProfile()->firstOrFail();

        return view('livewire.business.reviews', [
            'reviews' => $query
                ->with([
                    'reviewer:id,name',
                    'product:id,title',
                    'order:id,order_number,status',
                ])
                ->select([
                    'id',
                    'order_id',
                    'product_id',
                    'reviewer_id',
                    'rating',
                    'comment',
                    'seller_reply',
                    'replied_at',
                    'created_at',
                ])
                ->paginate(10)
                ->through(fn (OrderReview $review): OrderReview => $review->setAttribute(
                    'business_reviewer_name',
                    $this->buyerDisplayName($review->reviewer?->name),
                )),
            'totalReviewCount' => $totalReviewCount,
            'repliedCount' => $repliedCount,
            'averageRating' => $averageRating,
            'ratingCounts' => $ratingCounts,
            'hasFilters' => $this->search !== ''
                || $this->rating !== 'all'
                || $this->replyStatus !== 'all'
                || $this->sort !== 'newest',
            'storeUrl' => filled($profile->slug)
                ? route('store.show', ['slug' => $profile->slug])
                : route('seller.profile.edit'),
        ]);
    }

    private function sellerReviews(User $seller): Builder
    {
        return OrderReview::query()
            ->visible()
            ->where('seller_id', $seller->getKey())
            ->where('is_verified_purchase', true)
            ->eligibleForMarketplaceDisplay();
    }

    private function currentSeller(): User
    {
        $seller = auth()->user();

        abort_unless($seller instanceof User, 403);
        abort_unless($seller->activeSellerSubscription() !== null && $seller->sellerProfile()->exists(), 403);

        return $seller;
    }

    private function sanitizeFilters(): void
    {
        $this->search = mb_substr(
            trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->search)),
            0,
            80,
        );

        if (! in_array($this->rating, self::RATINGS, true)) {
            $this->rating = 'all';
        }

        if (! in_array($this->replyStatus, self::REPLY_STATUSES, true)) {
            $this->replyStatus = 'all';
        }

        if (! in_array($this->sort, self::SORTS, true)) {
            $this->sort = 'newest';
        }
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
}
