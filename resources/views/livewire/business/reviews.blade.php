<div class="space-y-6">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9 lg:px-10">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -right-48 top-1/2 size-[28rem] -translate-y-1/2 rounded-full border border-white/10">
                <div class="absolute inset-8 rounded-full border border-white/10"></div>
                <div class="absolute inset-16 rounded-full border border-white/10"></div>
                <div class="absolute inset-24 rounded-full border border-white/10"></div>
            </div>
            <div class="absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl"></div>
            <div class="absolute -bottom-36 left-1/3 size-72 rounded-full bg-emerald-300/10 blur-3xl"></div>
        </div>

        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.star variant="solid" class="size-3.5" />
                    {{ __('Business workspace') }}
                </p>
                <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">{{ __('Customer reviews') }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    {{ __('See verified feedback from your customers and respond directly from your review desk.') }}
                </p>
            </div>
            <a href="{{ $storeUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                <flux:icon.arrow-top-right-on-square class="size-4" />
                {{ __('View storefront') }}
            </a>
        </div>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Review summary') }}">
        @foreach ([
            ['all', __('All reviews'), $totalReviewCount, 'bg-primary-soft text-primary'],
            ['pending', __('Awaiting reply'), max(0, $totalReviewCount - $repliedCount), 'bg-warning-soft text-warning-ink'],
            ['replied', __('Replied'), $repliedCount, 'bg-success-soft text-success-ink'],
        ] as [$filter, $label, $count, $tone])
            <button
                type="button"
                wire:key="business-review-summary-{{ $filter }}"
                wire:click="filterReplyStatus('{{ $filter }}')"
                aria-pressed="{{ $replyStatus === $filter ? 'true' : 'false' }}"
                @class([
                    'flex min-h-24 items-center gap-3 rounded-2xl border bg-surface p-4 text-left shadow-soft transition hover:border-primary/40 hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                    'border-primary/40 ring-1 ring-primary/15' => $replyStatus === $filter,
                    'border-line' => $replyStatus !== $filter,
                ])
            >
                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone }}">
                    @if ($filter === 'all')
                        <flux:icon.star variant="solid" class="size-5" aria-hidden="true" />
                    @elseif ($filter === 'pending')
                        <flux:icon.clock class="size-5" aria-hidden="true" />
                    @else
                        <flux:icon.chat-bubble-left-right class="size-5" aria-hidden="true" />
                    @endif
                </span>
                <span class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $label }}</span>
                    <span class="mt-1 block text-2xl font-extrabold tabular-nums text-txt">{{ number_format($count) }}</span>
                </span>
            </button>
        @endforeach

        <div class="flex min-h-24 items-center gap-3 rounded-2xl border border-line bg-surface p-4 shadow-soft">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink">
                <flux:icon.star variant="solid" class="size-5" aria-hidden="true" />
            </span>
            <span class="min-w-0">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Average rating') }}</span>
                <span class="mt-1 flex items-center gap-2">
                    <span class="text-2xl font-extrabold tabular-nums text-txt">{{ $totalReviewCount > 0 ? number_format($averageRating, 1) : '–' }}</span>
                    @if ($totalReviewCount > 0)
                        <x-marketplace.stars :rating="$averageRating" size="size-3" />
                    @endif
                </span>
            </span>
        </div>
    </section>

    @if ($totalReviewCount > 0)
        <section class="rounded-2xl border border-line bg-surface p-4 shadow-soft sm:p-5" aria-labelledby="review-breakdown-title">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="review-breakdown-title" class="text-sm font-extrabold text-txt">{{ __('Rating breakdown') }}</h2>
                    <p class="mt-1 text-xs text-muted">{{ __('A quick view of your customers’ ratings.') }}</p>
                </div>
                <span class="text-xs font-bold text-muted">{{ trans_choice(':count review|:count reviews', $totalReviewCount, ['count' => number_format($totalReviewCount)]) }}</span>
            </div>

            <div class="grid gap-x-8 gap-y-2 sm:grid-cols-2">
                @foreach ([5, 4, 3, 2, 1] as $stars)
                    @php
                        $count = (int) $ratingCounts->get($stars, 0);
                        $percent = $totalReviewCount > 0 ? (int) round(($count / $totalReviewCount) * 100) : 0;
                    @endphp
                    <div class="flex items-center gap-2.5 text-xs">
                        <span class="inline-flex w-8 shrink-0 items-center gap-1 font-bold tabular-nums text-muted">
                            {{ $stars }}
                            <flux:icon.star variant="solid" class="size-3 text-warning" />
                        </span>
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-2" role="progressbar" aria-label="{{ trans_choice(':n star|:n stars', $stars, ['n' => $stars]) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                            <div class="h-full rounded-full bg-warning transition-all" style="width: {{ $percent }}%"></div>
                        </div>
                        <span class="w-8 shrink-0 text-right tabular-nums text-muted">{{ number_format($count) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="space-y-4" aria-labelledby="business-reviews-list-title">
        <div class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-3.5 sm:flex-row sm:items-end sm:justify-between sm:px-4">
            <div class="min-w-0">
                <h2 id="business-reviews-list-title" class="text-lg font-extrabold tracking-tight text-txt">{{ __('Your customer feedback') }}</h2>
                <p class="mt-1 text-xs text-muted" aria-live="polite">
                    {{ trans_choice(':count review|:count reviews', $reviews->total(), ['count' => number_format($reviews->total())]) }}
                </p>
            </div>
            <div class="grid gap-2 sm:min-w-[38rem] sm:grid-cols-[minmax(0,1fr)_9rem_11rem_10rem]">
                <label class="relative min-w-0">
                    <span class="sr-only">{{ __('Search customer reviews') }}</span>
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        maxlength="80"
                        placeholder="{{ __('Customer, order, or feedback') }}"
                        aria-label="{{ __('Search customer reviews') }}"
                        class="min-h-11 w-full rounded-xl border border-line bg-surface pl-9 pr-3 text-xs font-semibold text-txt outline-none transition placeholder:font-normal placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"
                    >
                </label>
                <label>
                    <span class="sr-only">{{ __('Filter by rating') }}</span>
                    <select wire:model.live="rating" aria-label="{{ __('Filter by rating') }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-xs font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <option value="all">{{ __('All ratings') }}</option>
                        @foreach ([5, 4, 3, 2, 1] as $stars)
                            <option value="{{ $stars }}">{{ trans_choice(':n star|:n stars', $stars, ['n' => $stars]) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="sr-only">{{ __('Filter by reply status') }}</span>
                    <select wire:model.live="replyStatus" aria-label="{{ __('Filter by reply status') }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-xs font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <option value="all">{{ __('All responses') }}</option>
                        <option value="pending">{{ __('Awaiting reply') }}</option>
                        <option value="replied">{{ __('Replied') }}</option>
                    </select>
                </label>
                <label>
                    <span class="sr-only">{{ __('Sort customer reviews') }}</span>
                    <select wire:model.live="sort" aria-label="{{ __('Sort customer reviews') }}" class="min-h-11 w-full rounded-xl border border-line bg-surface px-3 text-xs font-bold text-txt outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <option value="newest">{{ __('Newest first') }}</option>
                        <option value="oldest">{{ __('Oldest first') }}</option>
                        <option value="highest">{{ __('Highest rating') }}</option>
                        <option value="lowest">{{ __('Lowest rating') }}</option>
                    </select>
                </label>
            </div>
        </div>

        <div wire:loading.class="opacity-60" wire:target="search,rating,replyStatus,sort,filterReplyStatus,clearFilters,gotoPage,nextPage,previousPage" class="space-y-3 transition-opacity">
            @forelse ($reviews as $review)
                @php
                    $reviewerName = $review->business_reviewer_name;
                    $reviewerParts = preg_split('/\s+/u', $reviewerName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $reviewerInitials = collect($reviewerParts)->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
                    $isCanceledOrder = $review->order?->status === \App\Enums\OrderStatus::Refunded;
                @endphp

                <article wire:key="business-review-{{ $review->id }}" class="rounded-2xl border border-line bg-surface p-4 shadow-soft sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary">
                                {{ $reviewerInitials ?: '?' }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-extrabold text-txt">{{ $reviewerName }}</h3>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2 py-1 text-[10px] font-bold text-success-ink">
                                        <flux:icon.check class="size-3" aria-hidden="true" />
                                        {{ __('Verified purchase') }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-surface-2 px-2 py-1 text-[10px] font-bold text-muted">
                                        {{ $isCanceledOrder ? __('Canceled before fulfillment') : __('Completed order') }}
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-muted">
                                    <span>{{ $review->product?->title ?? __('Marketplace order') }}</span>
                                    @if ($review->order?->order_number)
                                        <span aria-hidden="true">·</span>
                                        <span class="font-mono">{{ $review->order->order_number }}</span>
                                    @endif
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $review->created_at?->toIso8601String() }}">{{ $review->created_at?->format('M j, Y') }}</time>
                                </div>
                                <div class="mt-2" aria-label="{{ trans_choice(':n star|:n stars', $review->rating, ['n' => $review->rating]) }}">
                                    <x-marketplace.stars :rating="$review->rating" size="size-3.5" />
                                </div>
                                <p class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-txt">
                                    {{ filled($review->comment) ? $review->comment : __('The customer left a rating without written feedback.') }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 sm:pt-1">
                            @if ($editingReviewId === (int) $review->getKey())
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-soft px-2.5 py-1.5 text-[10px] font-extrabold text-warning-ink">
                                    <flux:icon.pencil-square class="size-3.5" />
                                    {{ __('Editing response') }}
                                </span>
                            @elseif (filled($review->seller_reply))
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-success-soft px-2.5 py-1.5 text-[10px] font-extrabold text-success-ink">
                                    <flux:icon.check class="size-3.5" />
                                    {{ __('Replied') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-soft px-2.5 py-1.5 text-[10px] font-extrabold text-warning-ink">
                                    <flux:icon.clock class="size-3.5" />
                                    {{ __('Needs a reply') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($editingReviewId === (int) $review->getKey())
                        <form wire:submit="saveReply" class="mt-4 rounded-2xl border border-primary/20 bg-primary-soft/30 p-3.5 sm:p-4">
                            <label for="review-reply-{{ $review->id }}" class="block text-xs font-extrabold text-txt">{{ __('Your response') }}</label>
                            <textarea
                                id="review-reply-{{ $review->id }}"
                                wire:model="replyText"
                                rows="3"
                                maxlength="1000"
                                placeholder="{{ __('Thank the customer or address their feedback…') }}"
                                class="mt-2 min-h-24 w-full resize-y rounded-xl border border-line bg-surface px-3 py-2.5 text-sm text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"
                            ></textarea>
                            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    @error('replyText')
                                        <p role="alert" class="text-xs font-semibold text-danger">{{ $message }}</p>
                                    @else
                                        <p class="text-[11px] text-muted">{{ __('Your response will appear on your public storefront.') }}</p>
                                    @enderror
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="cancelReply" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-txt transition hover:bg-surface-2">
                                        {{ __('Cancel') }}
                                    </button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="saveReply" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover disabled:opacity-60">
                                        <flux:icon.paper-airplane class="size-4" />
                                        <span wire:loading.remove wire:target="saveReply">{{ __('Publish response') }}</span>
                                        <span wire:loading wire:target="saveReply">{{ __('Saving…') }}</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    @else
                        @if (filled($review->seller_reply))
                            <div class="mt-4 rounded-2xl border border-line bg-surface-2/70 p-3.5 sm:p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-extrabold text-txt">{{ __('Your response') }}</p>
                                    @if ($review->replied_at)
                                        <time class="text-[10px] font-medium text-muted" datetime="{{ $review->replied_at->toIso8601String() }}">
                                            {{ __('Responded :date', ['date' => $review->replied_at->format('M j, Y')]) }}
                                        </time>
                                    @endif
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-muted">{{ $review->seller_reply }}</p>
                            </div>
                        @endif
                        <div class="mt-4 flex justify-end">
                            <button type="button" wire:click="startReply({{ $review->id }})" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl {{ filled($review->seller_reply) ? 'border border-line bg-surface text-txt hover:bg-surface-2' : 'bg-primary text-primary-foreground hover:bg-primary-hover' }} px-3.5 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                                <flux:icon.chat-bubble-left-right class="size-4" />
                                {{ filled($review->seller_reply) ? __('Edit response') : __('Reply to review') }}
                            </button>
                        </div>
                    @endif
                </article>
            @empty
                <x-ui.empty-state
                    icon="star"
                    :title="$hasFilters ? __('No reviews match these filters') : __('No customer reviews yet')"
                    :text="$hasFilters
                        ? __('Try a different search, rating, or response status.')
                        : __('Verified feedback from completed or eligible canceled orders will appear here.')"
                >
                    <x-slot:action>
                        @if ($hasFilters)
                            <button type="button" wire:click="clearFilters" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line px-4 text-xs font-extrabold text-txt transition hover:bg-surface-2">
                                {{ __('Clear filters') }}
                            </button>
                        @else
                            <a href="{{ $storeUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover">
                                {{ __('View storefront') }}
                            </a>
                        @endif
                    </x-slot:action>
                </x-ui.empty-state>
            @endforelse
        </div>

        @if ($reviews->hasPages())
            <div>{{ $reviews->links() }}</div>
        @endif
    </section>
</div>
