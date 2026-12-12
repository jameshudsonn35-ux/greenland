@php
    $status = $order->status;
    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $statusLabel = \Illuminate\Support\Str::headline($statusValue);
    $currency = (string) $order->currency_code;
    $canConfirmCompletion = in_array($status, [\App\Enums\OrderStatus::Delivered, \App\Enums\OrderStatus::AwaitingBuyerConfirmation], true);
    $conversationClosed = $status->isTerminal();
    $otherParty = $viewerIsBuyer ? $order->seller : $order->buyer;
    $firstItem = $items->first();
    $itemCount = $items->count();
    $quantity = $items->sum('quantity');
    $statusClass = match ($status) {
        \App\Enums\OrderStatus::Completed => 'bg-success-soft text-success-ink',
        \App\Enums\OrderStatus::Refunded, \App\Enums\OrderStatus::Canceled => 'bg-danger-soft text-danger-ink',
        \App\Enums\OrderStatus::Disputed, \App\Enums\OrderStatus::Overdue, \App\Enums\OrderStatus::CancellationRequested, \App\Enums\OrderStatus::RefundPending, \App\Enums\OrderStatus::PartiallyRefunded => 'bg-warning-soft text-warning-ink',
        \App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::SellerAccepted, \App\Enums\OrderStatus::InProgress, \App\Enums\OrderStatus::Delivered, \App\Enums\OrderStatus::AwaitingBuyerConfirmation => 'bg-info-soft text-info-ink',
        default => 'bg-surface-2 text-muted',
    };
    $note = match (true) {
        $status === \App\Enums\OrderStatus::Paid && ! $viewerIsBuyer => [
            'icon' => 'chat-bubble-left-right',
            'tone' => 'info',
            'title' => __('Payment received.'),
            'body' => __('Complete the service, then use the delivery action below. The buyer will review it and confirm before your earnings are released.'),
        ],
        $status === \App\Enums\OrderStatus::Paid && $viewerIsBuyer => [
            'icon' => 'lock-closed',
            'tone' => 'warning',
            'title' => __('Payment received.'),
            'body' => __('The seller proceeds are held in a restricted wallet account until you confirm order completion.'),
        ],
        $status === \App\Enums\OrderStatus::AwaitingBuyerConfirmation && $viewerIsBuyer => [
            'icon' => 'check-circle',
            'tone' => 'success',
            'title' => __('The seller marked this order as delivered.'),
            'body' => __('Review the delivery details below. Confirm only when everything is as expected; confirmation releases the seller proceeds.'),
        ],
        $status === \App\Enums\OrderStatus::AwaitingBuyerConfirmation => [
            'icon' => 'clock',
            'tone' => 'info',
            'title' => __('Waiting for buyer confirmation'),
            'body' => __('Your earnings remain held until the buyer reviews the delivery and confirms the order.'),
        ],
        $canConfirmCompletion => [
            'icon' => 'check-circle',
            'tone' => 'success',
            'title' => __('Review your order'),
            'body' => __('Check the delivery and confirm completion when everything is as expected.'),
        ],
        $status === \App\Enums\OrderStatus::Completed => [
            'icon' => 'check-circle',
            'tone' => 'success',
            'title' => __('Order complete'),
            'body' => __('The seller proceeds have been released.'),
        ],
        $status === \App\Enums\OrderStatus::Refunded || $status === \App\Enums\OrderStatus::Canceled => [
            'icon' => 'arrow-uturn-left',
            'tone' => 'warning',
            'title' => __('Order closed'),
            'body' => __('This order was canceled or refunded.'),
        ],
        default => [
            'icon' => 'information-circle',
            'tone' => 'info',
            'title' => $statusLabel,
            'body' => __('The latest updates and discussion for this order are shown below.'),
        ],
    };
    $noteClass = match ($note['tone']) {
        'success' => 'bg-success-soft text-success-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        default => 'bg-info-soft text-info-ink',
    };
    $amount = $viewerIsBuyer ? $order->total : $order->seller_net;
    $amountLabel = $viewerIsBuyer ? __('Total paid') : __('Your earnings');
    $sellerProfile = $order->seller?->sellerProfile;
    $storeUrl = $viewerIsBuyer && $sellerProfile?->status === 'active'
        ? route('store.show', ['slug' => $sellerProfile->slug])
        : null;
    $profileAvatarUrl = $viewerIsBuyer ? ($sellerProfile?->display['url'] ?? null) : null;
    $otherPartyAvatarUrl = $profileAvatarUrl ?: $otherParty?->avatarUrl();
    $otherPartyName = $viewerIsBuyer
        ? ($sellerProfile?->store_name ?: $otherParty?->name)
        : $otherParty?->name;
    $otherPartyJoinedAt = $otherParty?->created_at?->format('M Y');
    $sellerReviewCount = $viewerIsBuyer ? (int) ($sellerProfile?->reviews_count ?? 0) : 0;
    $sellerCompletedOrders = $viewerIsBuyer ? (int) ($sellerProfile?->completed_orders_count ?? 0) : 0;
    $isVerifiedSeller = $viewerIsBuyer && (bool) ($sellerProfile?->is_verified ?? false);
@endphp

<x-marketplace.shell :title="__('Order :number', ['number' => $order->order_number])">
    <div class="mx-auto w-full max-w-6xl space-y-5" x-data="{ cancelOpen: false }" @keydown.escape.window="cancelOpen = false">
        <a href="{{ $showingBusinessOrderDesk ? route('seller.orders.index') : route('marketplace.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-muted transition hover:text-primary">
            <flux:icon.arrow-left class="size-4" />
            {{ $showingBusinessOrderDesk ? __('Back to customer orders') : __('Back to marketplace') }}
        </a>

        @if (session('status'))
            <p role="status" class="rounded-2xl bg-success-soft p-4 text-sm font-semibold text-success-ink">{{ session('status') }}</p>
        @endif
        @error('order')
            <p role="alert" class="rounded-2xl bg-danger-soft p-4 text-sm font-semibold text-danger-ink">{{ $message }}</p>
        @enderror
        @error('review')
            <p role="alert" class="rounded-2xl bg-danger-soft p-4 text-sm font-semibold text-danger-ink">{{ $message }}</p>
        @enderror
        @error('seller_report')
            <p role="alert" class="rounded-2xl bg-danger-soft p-4 text-sm font-semibold text-danger-ink">{{ $message }}</p>
        @enderror

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.8fr)_minmax(280px,1fr)]">
            <main class="min-w-0 space-y-5">
                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 items-center gap-4">
                            @if ($firstItem && ($imageUrl = \App\Support\Marketplace\MarketplaceMedia::url($firstItem->image_snapshot)))
                                <img src="{{ $imageUrl }}" alt="" class="size-16 shrink-0 rounded-2xl border border-line object-cover">
                            @else
                                <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-primary/10 text-primary">
                                    <flux:icon.shopping-bag class="size-7" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                <div class="mb-2 flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-[11px] text-muted">{{ $order->order_number }}</span>
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusClass }}">{{ $statusLabel }}</span>
                                    <span class="inline-flex rounded-full bg-surface-2 px-2.5 py-1 text-[10px] font-bold text-muted">
                                        {{ $viewerIsBuyer ? __('You are the buyer') : __('You are the seller') }}
                                    </span>
                                </div>
                                <h1 class="truncate text-lg font-extrabold tracking-tight sm:text-xl">
                                    {{ $firstItem?->title_snapshot ?? __('Marketplace order') }}
                                    @if ($itemCount > 1)
                                        <span class="text-muted">+{{ $itemCount - 1 }}</span>
                                    @endif
                                </h1>
                                <p class="mt-1 text-[11px] text-muted">
                                    {{ __('Ordered :date', ['date' => $order->created_at?->format('M j, Y · H:i')]) }}
                                    <span class="px-1">·</span>
                                    {{ trans_choice(':count item|:count items', $quantity, ['count' => $quantity]) }}
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0 sm:text-right">
                            <div class="text-2xl font-extrabold tracking-tight tabular-nums">
                                {{ \App\Support\Marketplace\MoneyFormatter::format($amount, $currency) }}
                            </div>
                            <div class="mt-1 text-[11px] text-muted">{{ $amountLabel }}</div>
                        </div>
                    </div>

                    @if (($viewerIsBuyer && $status === \App\Enums\OrderStatus::Paid) || ($viewerIsBuyer && $canConfirmCompletion))
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-5">
                            @if ($viewerIsBuyer && $status === \App\Enums\OrderStatus::Paid)
                                <button type="button" @click="cancelOpen = true" class="inline-flex h-10 items-center gap-2 rounded-xl border border-danger/30 bg-surface px-4 text-xs font-extrabold text-danger transition hover:bg-danger-soft">
                                    <flux:icon.x-circle class="size-4" />
                                    {{ __('Cancel order and get a full refund') }}
                                </button>
                            @elseif ($viewerIsBuyer && $canConfirmCompletion)
                                <form method="POST" action="{{ route('marketplace.order.complete', ['uuid' => $order->uuid]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-white transition hover:opacity-90">
                                        <flux:icon.check class="size-4" />
                                        {{ __('Confirm delivery and release payment') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="flex items-start gap-3.5 rounded-3xl border border-line bg-surface p-5 shadow-soft">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $noteClass }}">
                        <flux:icon :name="$note['icon']" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold">{{ $note['title'] }}</h2>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ $note['body'] }}</p>
                    </div>
                </section>

                @if ($canSellerMarkDelivered)
                    <section class="rounded-3xl border border-primary/20 bg-primary-soft/40 p-5 shadow-soft sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary text-primary-foreground">
                                <flux:icon.check-circle class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-extrabold">{{ __('Ready to mark this service as delivered?') }}</h2>
                                <p class="mt-1 text-xs leading-relaxed text-muted">
                                    {{ __('Add a delivery summary for the buyer. Your proceeds stay held until they review it and confirm.') }}
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('seller.orders.deliver', ['uuid' => $order->uuid]) }}" class="mt-4 space-y-3">
                            @csrf
                            <div>
                                <label for="order-delivery-note" class="mb-1.5 block text-xs font-bold">{{ __('Delivery summary') }}</label>
                                <textarea id="order-delivery-note" name="delivery_note" rows="4" maxlength="5000" required
                                          placeholder="{{ __('Describe what you delivered and where the buyer can find it…') }}"
                                          class="w-full resize-y rounded-xl border border-line bg-surface px-3 py-2.5 text-sm leading-relaxed outline-none transition placeholder:text-muted/70 focus:border-primary focus:ring-2 focus:ring-primary/20">{{ old('delivery_note') }}</textarea>
                                @error('delivery_note')
                                    <p role="alert" class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-[11px] leading-relaxed text-muted">{{ __('This tells the buyer the service is ready for review; it does not release the money yet.') }}</p>
                                <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                    <flux:icon.check-circle class="size-4" />
                                    {{ __('Mark as delivered') }}
                                </button>
                            </div>
                        </form>
                    </section>
                @endif

                @if ($latestDelivery)
                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-success-soft text-success-ink">
                                <flux:icon.check-badge class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-sm font-extrabold">{{ $viewerIsBuyer ? __('Seller delivery') : __('Your delivery update') }}</h2>
                                <p class="mt-0.5 text-[11px] text-muted">{{ __('Submitted :date', ['date' => $latestDelivery->delivered_at?->format('M j, Y · H:i')]) }}</p>
                            </div>
                        </div>
                        @if ($latestDelivery->delivery_note)
                            <p class="mt-4 whitespace-pre-line break-words rounded-2xl border border-line bg-background/70 p-4 text-sm leading-relaxed text-txt">{{ $latestDelivery->delivery_note }}</p>
                        @endif
                    </section>
                @endif

                @if ($review)
                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-warning-soft text-warning-ink">
                                <flux:icon.star variant="solid" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-sm font-extrabold">{{ __('Your seller review') }}</h2>
                                <div class="mt-2 flex gap-1" aria-label="{{ trans_choice(':n star|:n stars', $review->rating, ['n' => $review->rating]) }}">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <flux:icon.star variant="solid" @class(['size-4', 'text-warning' => $star <= $review->rating, 'text-line' => $star > $review->rating]) />
                                    @endfor
                                </div>
                                @if ($review->comment)
                                    <p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-muted">{{ $review->comment }}</p>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif

                @if ($order->seller_id !== null)
                    <section class="overflow-hidden rounded-3xl border border-line bg-surface shadow-soft">
                        <header class="flex items-center gap-3 border-b border-line px-5 py-4 sm:px-6">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                                <flux:icon.chat-bubble-left-right class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-extrabold">{{ __('Order conversation') }}</h2>
                                <p class="mt-0.5 truncate text-[11px] text-muted">
                                    {{ $otherParty?->name ?? __('Order participant') }}
                                    <span class="px-1">·</span>
                                    {{ trans_choice(':count message|:count messages', $messages->count(), ['count' => $messages->count()]) }}
                                </p>
                            </div>
                        </header>

                        <div class="border-b border-line bg-primary/5 px-5 py-3 text-[11px] leading-relaxed text-muted sm:px-6">
                            {{ __('Keep order questions and delivery updates in this conversation so both participants can refer back to them.') }}
                        </div>

                        <div class="max-h-[34rem] min-h-40 space-y-3 overflow-y-auto bg-background/50 px-4 py-5 sm:px-6" aria-live="polite">
                            @forelse ($messages as $message)
                                @php($isOwnMessage = (int) $message->sender_id === (int) auth()->id())
                                <div @class(['flex', 'justify-end' => $isOwnMessage, 'justify-start' => ! $isOwnMessage])>
                                    <article @class([
                                        'max-w-[88%] rounded-2xl border px-4 py-3 sm:max-w-[78%]',
                                        'border-primary/15 bg-primary/10' => $isOwnMessage,
                                        'border-line bg-surface' => ! $isOwnMessage,
                                    ])>
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <p class="text-[11px] font-extrabold">{{ $isOwnMessage ? __('You') : ($message->sender?->name ?? __('Order participant')) }}</p>
                                            <time class="text-[10px] text-muted" datetime="{{ $message->created_at?->toIso8601String() }}">
                                                {{ $message->created_at?->format('M j, Y · H:i') }}
                                            </time>
                                        </div>
                                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed">{{ $message->body }}</p>
                                    </article>
                                </div>
                            @empty
                                <div class="grid min-h-32 place-items-center rounded-2xl border border-dashed border-line bg-surface px-4 py-6 text-center">
                                    <div>
                                        <span class="mx-auto grid size-10 place-items-center rounded-xl bg-surface-2 text-muted">
                                            <flux:icon.chat-bubble-left-right class="size-5" />
                                        </span>
                                        <p class="mt-3 text-xs font-bold">{{ __('No messages yet') }}</p>
                                        <p class="mt-1 text-[11px] text-muted">
                                            {{ $conversationClosed
                                                ? __('No messages were exchanged before this order was closed.')
                                                : __('Start the conversation about this order below.') }}
                                        </p>
                                    </div>
                                </div>
                            @endforelse
                        </div>

                        @if ($conversationClosed)
                            <div role="status" class="flex items-center gap-3 border-t border-line bg-surface-2 px-5 py-4 sm:px-6">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                                    <flux:icon.lock-closed class="size-4" />
                                </span>
                                <div>
                                    <p class="text-xs font-extrabold">{{ __('Conversation closed') }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">{{ __('This order is sealed. You can no longer send messages.') }}</p>
                                </div>
                            </div>
                        @else
                            <form method="POST" action="{{ route($showingBusinessOrderDesk ? 'seller.orders.messages.store' : 'marketplace.order.messages.store', ['uuid' => $order->uuid]) }}" class="border-t border-line p-4 sm:p-5">
                                @csrf
                                <label for="order-message" class="mb-2 block text-xs font-bold">
                                    {{ $showingBusinessOrderDesk ? __('Reply to your customer') : __('Message the other participant') }}
                                </label>
                                <div class="flex items-end gap-2">
                                    <textarea id="order-message" name="body" rows="2" maxlength="5000" required
                                              aria-label="{{ __('Message') }}"
                                              placeholder="{{ $showingBusinessOrderDesk ? __('Write an update or delivery details for your customer…') : __('Write a message about this order…') }}"
                                              class="min-h-20 flex-1 resize-y rounded-xl border border-line bg-surface px-3 py-2.5 text-sm outline-none transition placeholder:text-muted/70 focus:border-primary focus:ring-2 focus:ring-primary/20">{{ old('body') }}</textarea>
                                    <button type="submit" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-white transition hover:opacity-90">
                                        <flux:icon.paper-airplane class="size-4" />
                                        <span class="hidden sm:inline">{{ __('Send') }}</span>
                                    </button>
                                </div>
                                @error('body')
                                    <p role="alert" class="mt-2 text-xs font-semibold text-danger">{{ $message }}</p>
                                @enderror
                            </form>
                        @endif
                    </section>
                @endif
            </main>

            <aside class="min-w-0 space-y-5 lg:sticky lg:top-24 lg:self-start">
                @if ($otherParty)
                    <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
                        <h2 class="mb-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">
                            {{ $viewerIsBuyer ? __('Your seller') : __('Your buyer') }}
                        </h2>
                        <div class="flex items-start gap-3">
                            <x-ui.avatar :name="$otherPartyName ?? __('Order participant')" :src="$otherPartyAvatarUrl" size="lg" class="ring-2 ring-primary/10" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-extrabold">{{ $otherPartyName ?? __('Order participant') }}</p>
                                    @if ($isVerifiedSeller)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-success-soft px-2 py-1 text-[10px] font-extrabold text-success-ink">
                                            <flux:icon.shield-check class="size-3.5" />
                                            {{ __('Verified seller') }}
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-muted">
                                    @if ($viewerIsBuyer && $sellerReviewCount > 0)
                                        <span class="inline-flex items-center gap-1 font-bold text-txt">
                                            <flux:icon.star variant="solid" class="size-3.5 text-warning" />
                                            {{ number_format((float) $sellerProfile->avg_rating, 1) }}
                                            <span class="font-medium text-muted">({{ trans_choice(':count review|:count reviews', $sellerReviewCount, ['count' => number_format($sellerReviewCount)]) }})</span>
                                        </span>
                                    @else
                                        <span>{{ __('Member since :date', ['date' => $otherPartyJoinedAt ?? __('recently')]) }}</span>
                                    @endif
                                    @if ($viewerIsBuyer && $sellerCompletedOrders > 0)
                                        <span>{{ trans_choice(':count completed sale|:count completed sales', $sellerCompletedOrders, ['count' => number_format($sellerCompletedOrders)]) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if ($storeUrl)
                            <a href="{{ $storeUrl }}" class="mt-4 inline-flex h-10 w-full items-center justify-center gap-2 rounded-xl border border-line text-xs font-extrabold transition hover:border-primary hover:text-primary-ink">
                                <flux:icon.building-storefront class="size-4" />
                                {{ __('View seller store') }}
                            </a>
                        @endif
                        @if ($viewerIsBuyer)
                            <div class="mt-4 grid gap-2 border-t border-line pt-4 sm:grid-cols-2">
                                @if ($canLeaveReview)
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-modal', { name: 'seller-review-modal' })"
                                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-3 text-xs font-extrabold text-white transition hover:bg-primary-hover"
                                    >
                                        <flux:icon.star variant="solid" class="size-4" />
                                        {{ __('Leave a review') }}
                                    </button>
                                @endif
                                @if ($canReportSeller && ! $hasReportedSeller)
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-modal', { name: 'seller-report-modal' })"
                                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-danger/25 bg-danger-soft/50 px-3 text-xs font-extrabold text-danger transition hover:bg-danger-soft"
                                    >
                                        <flux:icon.flag class="size-4" />
                                        {{ __('Report seller') }}
                                    </button>
                                @elseif ($hasReportedSeller)
                                    <p role="status" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-success-soft px-3 text-xs font-bold text-success-ink">
                                        <flux:icon.check class="size-4" />
                                        {{ __('Report submitted') }}
                                    </p>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif

                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
                    <h2 class="mb-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Order summary') }}</h2>
                    <ul class="space-y-3">
                        @foreach ($items as $item)
                            <li class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold leading-relaxed">{{ $item->title_snapshot }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ __('Qty :n', ['n' => $item->quantity]) }}</p>
                                </div>
                                <p class="shrink-0 text-xs font-bold tabular-nums">
                                    {{ \App\Support\Marketplace\MoneyFormatter::format($item->line_total, $item->currency_code) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-4 space-y-2 border-t border-line pt-4 text-xs">
                        @if ($viewerIsBuyer)
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">{{ __('Subtotal') }}</dt>
                                <dd class="font-semibold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($order->subtotal, $currency) }}</dd>
                            </div>
                            @if ($order->discount_amount !== '0.00000000')
                                <div class="flex justify-between gap-3 text-success-ink">
                                    <dt>{{ __('Discount') }}</dt>
                                    <dd class="font-semibold tabular-nums">-{{ \App\Support\Marketplace\MoneyFormatter::format($order->discount_amount, $currency) }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">{{ __('Service fee') }}</dt>
                                <dd class="font-semibold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($order->fee_total, $currency) }}</dd>
                            </div>
                            @if ($order->tax_total !== '0.00000000')
                                <div class="flex justify-between gap-3">
                                    <dt class="text-muted">{{ __('Tax') }}</dt>
                                    <dd class="font-semibold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($order->tax_total, $currency) }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-3 border-t border-line pt-3">
                                <dt class="font-extrabold">{{ __('Total paid') }}</dt>
                                <dd class="font-extrabold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($order->total, $currency) }}</dd>
                            </div>
                        @else
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">{{ __('Sale') }}</dt>
                                <dd class="font-semibold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($order->seller_gross, $currency) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">{{ __('Marketplace fee') }}</dt>
                                <dd class="font-semibold tabular-nums">-{{ \App\Support\Marketplace\MoneyFormatter::format($order->seller_fee, $currency) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3 border-t border-line pt-3">
                                <dt class="font-extrabold">{{ __('Your earnings') }}</dt>
                                <dd class="font-extrabold tabular-nums">{{ \App\Support\Marketplace\MoneyFormatter::format($order->seller_net, $currency) }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section class="rounded-3xl border border-line bg-surface p-5 shadow-soft">
                    <h2 class="mb-4 text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ __('Order timeline') }}</h2>
                    <ol class="space-y-4">
                        @forelse ($order->transitions as $transition)
                            <li class="flex gap-3">
                                <span @class([
                                    'mt-0.5 grid size-5 shrink-0 place-items-center rounded-full',
                                    'bg-primary text-white',
                                ])>
                                    <flux:icon.check class="size-3" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold">{{ \Illuminate\Support\Str::headline($transition->to_state) }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ $transition->created_at?->format('M j, Y · H:i') }}</p>
                                    @if ($transition->actor_type)
                                        <p class="mt-0.5 text-[10px] text-muted">{{ __('Updated by :actor', ['actor' => \Illuminate\Support\Str::headline($transition->actor_type)]) }}</p>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="flex gap-3">
                                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-primary text-white">
                                    <flux:icon.check class="size-3" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold">{{ __('Order placed') }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ $order->created_at?->format('M j, Y · H:i') }}</p>
                                </div>
                            </li>
                        @endforelse
                    </ol>
                </section>
            </aside>
        </div>

        @if ($canLeaveReview)
            <x-ui.modal
                name="seller-review-modal"
                max-width="md"
                aria-labelledby="seller-review-modal-title"
                x-init="{{ $errors->hasAny(['rating', 'comment']) ? 'open = true' : '' }}"
            >
                <x-slot:title>
                    <span id="seller-review-modal-title">{{ __('Rate your seller') }}</span>
                </x-slot:title>
                <x-slot:description>
                    {{ $status === \App\Enums\OrderStatus::Completed
                        ? __('Share how your completed order went.')
                        : __('You can leave feedback about the seller even though this order was canceled and refunded.') }}
                </x-slot:description>

                <form method="POST" action="{{ route('marketplace.order.reviews.store', ['uuid' => $order->uuid]) }}" class="space-y-5">
                    @csrf
                    <fieldset>
                        <legend class="mb-2 block text-xs font-bold">{{ __('Your rating') }}</legend>
                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Select a rating from one to five stars') }}">
                            @for ($star = 1; $star <= 5; $star++)
                                <label class="cursor-pointer">
                                    <input
                                        type="radio"
                                        name="rating"
                                        value="{{ $star }}"
                                        required
                                        aria-label="{{ trans_choice(':n star|:n stars', $star, ['n' => $star]) }}"
                                        @checked((string) old('rating') === (string) $star)
                                        class="peer sr-only"
                                    >
                                    <span class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-line px-3 text-xs font-bold text-muted transition hover:border-warning hover:bg-warning-soft peer-checked:border-warning peer-checked:bg-warning-soft peer-checked:text-warning-ink peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-primary">
                                        <flux:icon.star variant="solid" class="size-4" />
                                        {{ $star }}
                                    </span>
                                </label>
                            @endfor
                        </div>
                        @error('rating')
                            <p role="alert" class="mt-2 text-xs font-semibold text-danger">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label for="seller-review-comment" class="mb-2 block text-xs font-bold">
                            {{ __('Review') }} <span class="font-normal text-muted">({{ __('optional') }})</span>
                        </label>
                        <textarea
                            id="seller-review-comment"
                            name="comment"
                            rows="4"
                            maxlength="1000"
                            placeholder="{{ __('What should other buyers know?') }}"
                            class="w-full resize-y rounded-xl border border-line bg-surface px-3 py-2.5 text-sm outline-none transition placeholder:text-muted/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                        >{{ old('comment') }}</textarea>
                        @error('comment')
                            <p role="alert" class="mt-2 text-xs font-semibold text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close-modal', { name: 'seller-review-modal' })" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line px-4 text-xs font-bold transition hover:bg-surface-2">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-white transition hover:bg-primary-hover">
                            <flux:icon.paper-airplane class="size-4" />
                            {{ __('Submit review') }}
                        </button>
                    </div>
                </form>
            </x-ui.modal>
        @endif

        @if ($canReportSeller && ! $hasReportedSeller)
            <x-ui.modal
                name="seller-report-modal"
                max-width="lg"
                aria-labelledby="seller-report-modal-title"
                x-init="{{ $errors->hasAny(['reason', 'details']) ? 'open = true' : '' }}"
            >
                <x-slot:title>
                    <span id="seller-report-modal-title">{{ __('Report this seller') }}</span>
                </x-slot:title>
                <x-slot:description>
                    {{ __('Tell Greenland Support what happened. Your report is private and will be reviewed by our team.') }}
                </x-slot:description>

                <form method="POST" action="{{ route('marketplace.order.reports.store', ['uuid' => $order->uuid]) }}" class="space-y-4">
                    @csrf
                    <fieldset>
                        <legend class="mb-2 block text-xs font-extrabold">{{ __('Reason for report') }}</legend>
                        <div class="grid max-h-72 gap-2 overflow-y-auto pr-1 sm:grid-cols-2">
                            @foreach ($reportReasons as $reason)
                                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-surface p-3 transition hover:border-primary/40 has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                                    <input
                                        type="radio"
                                        name="reason"
                                        value="{{ $reason->value }}"
                                        required
                                        @checked(old('reason') === $reason->value)
                                        class="mt-0.5 size-4 shrink-0 accent-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                    >
                                    <span class="grid gap-1">
                                        <span class="text-xs font-extrabold">{{ $reason->label() }}</span>
                                        <span class="text-[11px] leading-relaxed text-muted">{{ $reason->description() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('reason')
                            <p role="alert" class="mt-2 text-xs font-semibold text-danger">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label for="seller-report-details" class="mb-2 block text-xs font-bold">
                            {{ __('What happened?') }} <span class="font-normal text-muted">({{ __('optional') }})</span>
                        </label>
                        <textarea
                            id="seller-report-details"
                            name="details"
                            rows="3"
                            maxlength="2000"
                            placeholder="{{ __('Add the details that will help us review your report.') }}"
                            class="w-full resize-y rounded-xl border border-line bg-surface px-3 py-2.5 text-sm outline-none transition placeholder:text-muted/70 focus:border-primary focus:ring-2 focus:ring-primary/20"
                        >{{ old('details') }}</textarea>
                        @error('details')
                            <p role="alert" class="mt-2 text-xs font-semibold text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close-modal', { name: 'seller-report-modal' })" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line px-4 text-xs font-bold transition hover:bg-surface-2">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-danger px-4 text-xs font-extrabold text-white transition hover:opacity-90">
                            <flux:icon.flag class="size-4" />
                            {{ __('Send report') }}
                        </button>
                    </div>
                </form>
            </x-ui.modal>
        @endif

        @if ($viewerIsBuyer && $status === \App\Enums\OrderStatus::Paid)
            <div
                x-show="cancelOpen"
                x-cloak
                x-transition.opacity
                class="fixed inset-0 z-[95] flex items-end justify-center sm:items-center sm:p-4"
                role="presentation"
            >
                <button type="button" class="absolute inset-0 bg-black/55 backdrop-blur-sm" aria-label="{{ __('Close confirmation') }}" @click="cancelOpen = false"></button>
                <section
                    x-trap.noscroll="cancelOpen"
                    x-show="cancelOpen"
                    x-transition
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="cancel-order-title"
                    class="relative w-full max-w-md rounded-t-3xl border border-line bg-surface p-5 shadow-soft sm:rounded-2xl sm:p-6"
                >
                    <span class="grid size-11 place-items-center rounded-2xl bg-danger-soft text-danger-ink">
                        <flux:icon.exclamation-triangle class="size-5" />
                    </span>
                    <h2 id="cancel-order-title" class="mt-4 text-base font-extrabold">{{ __('Cancel this order?') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">
                        {{ __('The order will be canceled, the full payment will be refunded to your wallet balance, and the seller will be notified. This cannot be undone.') }}
                    </p>

                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" @click="cancelOpen = false" class="inline-flex h-10 items-center justify-center rounded-xl border border-line px-4 text-xs font-bold transition hover:bg-surface-2">
                            {{ __('Keep order') }}
                        </button>
                        <form method="POST" action="{{ route('marketplace.order.refund', ['uuid' => $order->uuid]) }}">
                            @csrf
                            <button type="submit" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-danger px-4 text-xs font-extrabold text-white transition hover:opacity-90 sm:w-auto">
                                <flux:icon.x-circle class="size-4" />
                                {{ __('Confirm cancellation') }}
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-marketplace.shell>
