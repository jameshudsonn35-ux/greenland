<section class="space-y-5" wire:poll.{{ $active ? '5s' : '15s' }}.visible="refresh">
    <header class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-primary-deep via-primary to-primary-hover px-5 py-6 text-white shadow-soft sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-20 -top-32 size-80 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wide text-white">
                    <flux:icon.chat-bubble-left-right class="size-3.5" />
                    {{ $businessWorkspace ? __('Customer conversations') : __('Stay connected') }}
                </p>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ $businessWorkspace ? __('Customer messages') : __('Messages') }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/80">
                    {{ $businessWorkspace ? __('Reply to customers who contact your store or have an active order.') : __('Chat with sellers and keep your order conversations together.') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($businessWorkspace)
                    <a href="{{ route('seller.orders.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                        <flux:icon.cube class="size-4" />
                        {{ __('Customer orders') }}
                    </a>
                    <a href="{{ route('seller.products.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-extrabold text-white transition hover:bg-white/15">
                        <flux:icon.shopping-bag class="size-4" />
                        {{ __('Manage products') }}
                    </a>
                @else
                    <a href="{{ route('marketplace.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-white px-4 text-xs font-extrabold text-primary-deep transition hover:bg-white/90">
                        <flux:icon.squares-2x2 class="size-4" />
                        {{ __('Browse marketplace') }}
                    </a>
                    <a href="{{ route('orders') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-extrabold text-white transition hover:bg-white/15">
                        <flux:icon.cube class="size-4" />
                        {{ __('My orders') }}
                    </a>
                @endif
            </div>
        </div>
    </header>

    <div class="overflow-hidden rounded-3xl border border-line bg-surface shadow-sm">
        <div class="grid h-[calc(100dvh-17rem)] min-h-[34rem] grid-cols-1 lg:h-[calc(100dvh-15rem)] lg:grid-cols-[340px_minmax(0,1fr)]">
            <aside class="{{ $active ? 'hidden lg:flex' : 'flex' }} min-h-0 flex-col border-line lg:border-r">
                <div class="shrink-0 space-y-3 border-b border-line p-3.5">
                    <label class="relative block">
                        <span class="sr-only">{{ __('Search conversations') }}</span>
                        <flux:icon.magnifying-glass class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted" />
                        <input
                            type="search"
                            wire:model.live.debounce.400ms="search"
                            placeholder="{{ __('Search conversations...') }}"
                            class="min-h-10 w-full rounded-xl border border-line bg-surface-2 pl-9 pr-3 text-xs text-txt outline-none transition placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/20"
                        >
                    </label>

                    <div class="flex gap-1 overflow-x-auto rounded-xl border border-line bg-surface-2 p-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="{{ __('Filter conversations') }}">
                        @foreach (['all' => __('All'), 'unread' => __('Unread'), 'orders' => __('Orders'), 'archived' => __('Archived')] as $filterKey => $filterLabel)
                            <button
                                type="button"
                                wire:key="message-filter-{{ $filterKey }}"
                                wire:click="setFilter('{{ $filterKey }}')"
                                role="tab"
                                aria-selected="{{ $filter === $filterKey ? 'true' : 'false' }}"
                                @class([
                                    'inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition',
                                    'bg-primary text-primary-foreground' => $filter === $filterKey,
                                    'text-muted hover:bg-surface hover:text-txt' => $filter !== $filterKey,
                                ])
                            >
                                {{ $filterLabel }}
                                @if ($filterKey === 'unread' && $unread > 0)
                                    <span class="rounded-full bg-white/20 px-1.5 text-[9px] font-extrabold tabular-nums">{{ $unread > 99 ? '99+' : $unread }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto">
                    @forelse ($list as $thread)
                        <button
                            type="button"
                            wire:key="message-thread-{{ $thread['key'] }}"
                            wire:click="setActive('{{ $thread['key'] }}')"
                            @class([
                                'flex w-full items-center gap-3 border-b border-line/70 px-3.5 py-3 text-left transition hover:bg-surface-2',
                                'bg-primary/5' => $active && $active['key'] === $thread['key'],
                            ])
                        >
                            <x-ui.avatar :name="$thread['name']" :src="$thread['avatar']" size="md" />
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="flex min-w-0 items-center gap-1.5">
                                        <span class="truncate text-xs font-extrabold text-txt">{{ $thread['name'] }}</span>
                                        @if ($thread['verified'])
                                            <flux:icon.shield-check class="size-3.5 shrink-0 text-primary" />
                                        @endif
                                    </span>
                                    <span class="shrink-0 text-[10px] text-muted">{{ $thread['last_at']?->format('M j') }}</span>
                                </span>
                                <span class="mt-1 flex items-center justify-between gap-2">
                                    <span class="min-w-0">
                                        <span class="block truncate text-[11px] font-medium text-muted">{{ $thread['preview'] }}</span>
                                        <span class="mt-0.5 block truncate text-[10px] text-muted/80">{{ $thread['context'] }}</span>
                                    </span>
                                    @if ($thread['unread'] > 0)
                                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-primary text-[9px] font-extrabold text-primary-foreground">{{ $thread['unread'] > 99 ? '99+' : $thread['unread'] }}</span>
                                    @endif
                                </span>
                            </span>
                        </button>
                    @empty
                        @if ($businessWorkspace)
                            <x-ui.empty-state
                                icon="inbox"
                                :title="$search !== '' ? __('No results') : ($filter === 'unread' ? __('No unread customer messages') : __('No customer conversations yet'))"
                                :text="$search !== '' ? __('Try a different search.') : __('Messages from buyers who contact your store or place orders will appear here.')"
                                compact
                                class="m-3"
                            />
                        @else
                            <div class="px-6 py-12 text-center">
                                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary">
                                    <flux:icon.chat-bubble-left-right class="size-6" />
                                </span>
                                <p class="mt-3 text-sm font-extrabold text-txt">
                                    {{ $search !== '' ? __('No results') : ($filter === 'unread' ? __('You are all caught up') : __('No conversations yet')) }}
                                </p>
                                <p class="mx-auto mt-1 max-w-[230px] text-[11px] leading-relaxed text-muted">
                                    {{ $search !== '' ? __('Try a different search.') : __('Your marketplace and order conversations will appear here when available.') }}
                                </p>
                            </div>
                        @endif
                    @endforelse
                </div>
            </aside>

            <section class="{{ $active ? 'flex' : 'hidden lg:flex' }} min-h-0 min-w-0 flex-col">
                @if ($active)
                    <header class="flex shrink-0 items-center gap-2.5 border-b border-line px-3 py-3 sm:px-4">
                        <button
                            type="button"
                            wire:click="back"
                            class="shrink-0 rounded-lg p-1.5 text-muted transition hover:bg-surface-2 lg:hidden"
                            aria-label="{{ __('Back to conversations') }}"
                        >
                            <flux:icon.arrow-left class="size-5" />
                        </button>
                        <x-ui.avatar :name="$active['name']" :src="$active['avatar']" size="md" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="truncate text-sm font-extrabold text-txt">{{ $active['name'] }}</span>
                                @if ($active['verified'])
                                    <flux:icon.shield-check class="size-4 shrink-0 text-primary" />
                                @endif
                            </div>
                            <div class="mt-0.5 truncate text-[11px] text-muted">
                                @if ($active['order'])
                                    {{ __('Order :reference', ['reference' => $active['order']['reference']]) }} · {{ $active['order']['status'] }}
                                @elseif ($active['archived'])
                                    {{ __('Archived conversation') }}
                                @elseif ($active['blocked'])
                                    {{ __('Blocked conversation') }}
                                @elseif ($active['product'])
                                    {{ $active['product'] }}
                                @else
                                    {{ __('Marketplace conversation') }}
                                @endif
                            </div>
                        </div>

                        @if ($active['order'])
                            <a
                                href="{{ $active['order']['url'] }}"
                                wire:navigate
                                class="hidden min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-line bg-surface-2 px-3 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 sm:inline-flex"
                            >
                                <flux:icon.cube class="size-4" />
                                {{ __('View order') }}
                            </a>
                        @endif

                        <details class="relative shrink-0">
                            <summary class="grid size-9 cursor-pointer list-none place-items-center rounded-lg text-muted transition hover:bg-surface-2 [&::-webkit-details-marker]:hidden" aria-label="{{ __('More conversation options') }}">
                                <flux:icon.ellipsis-horizontal class="size-5" />
                            </summary>
                            <div class="absolute right-0 top-full z-30 mt-1 w-52 rounded-xl border border-line bg-surface p-1.5 shadow-soft">
                                @if ($active['order'] && $active['order']['url'])
                                    <a href="{{ $active['order']['url'] }}" wire:navigate class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-semibold text-txt hover:bg-surface-2 sm:hidden">
                                        <flux:icon.cube class="size-4 text-muted" />
                                        {{ __('View order') }}
                                    </a>
                                @endif
                                @if ($active['store_url'])
                                    <a href="{{ $active['store_url'] }}" wire:navigate class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-semibold text-txt hover:bg-surface-2">
                                        <flux:icon.building-storefront class="size-4 text-muted" />
                                        {{ __('View store') }}
                                    </a>
                                @endif
                                @if ($active['can_archive'])
                                    <button type="button" wire:click="toggleArchive" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-semibold text-txt hover:bg-surface-2">
                                        <flux:icon.archive-box class="size-4 text-muted" />
                                        {{ $active['archived'] ? __('Unarchive conversation') : __('Archive conversation') }}
                                    </button>
                                @endif
                                @if ($active['can_block'])
                                    <button
                                        type="button"
                                        wire:click="toggleBlock"
                                        wire:confirm="{{ $active['i_blocked'] ? __('Unblock this user?') : __('Block this user? They will not be able to message you.') }}"
                                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-semibold text-danger hover:bg-danger/10"
                                    >
                                        <flux:icon.no-symbol class="size-4" />
                                        {{ $active['i_blocked'] ? __('Unblock user') : __('Block user') }}
                                    </button>
                                @endif
                            </div>
                        </details>
                    </header>

                    @if ($active['order'])
                        <div class="flex shrink-0 items-center gap-2 border-b border-line bg-primary-soft/40 px-4 py-2 text-[11px] text-muted">
                            <flux:icon.lock-closed class="size-3.5 shrink-0 text-primary" />
                            <span>{{ __('Keep order communication here. Never send passwords or payment details in chat.') }}</span>
                        </div>
                    @elseif ($active['product'])
                        <div class="flex shrink-0 items-center gap-2 border-b border-line bg-surface-2 px-4 py-2 text-[11px] text-muted">
                            <flux:icon.shopping-bag class="size-3.5 shrink-0 text-primary" />
                            <span class="truncate">{{ __('Conversation about :product', ['product' => $active['product']]) }}</span>
                        </div>
                    @endif

                    <div
                        wire:key="message-history-{{ $active['key'] }}"
                        x-data="{
                            stick: true,
                            init() {
                                this.$nextTick(() => this.down());
                                new MutationObserver(() => { if (this.stick) this.down(); }).observe(this.$refs.thread, { childList: true, subtree: true });
                            },
                            down() { this.$refs.thread.scrollTop = this.$refs.thread.scrollHeight; },
                            onScroll() {
                                const element = this.$refs.thread;
                                this.stick = element.scrollHeight - element.scrollTop - element.clientHeight < 120;
                            }
                        }"
                        x-on:message-sent.window="stick = true; $nextTick(() => down())"
                        x-on:chat-opened.window="stick = true; $nextTick(() => down())"
                        x-ref="thread"
                        x-on:scroll.passive="onScroll()"
                        class="min-h-0 flex-1 overflow-y-auto bg-background px-3 py-4 sm:px-5"
                        aria-live="polite"
                    >
                        @if ($more)
                            <div class="mb-3 text-center">
                                <button type="button" wire:click="loadEarlier" class="btn btn-ghost !min-h-8 !py-1 text-[11px]">
                                    {{ __('Load earlier messages') }}
                                </button>
                            </div>
                        @endif

                        @php($day = null)
                        @forelse ($rows as $message)
                            @if ($message['day'] !== $day)
                                @php($day = $message['day'])
                                <div class="my-4 flex items-center gap-3">
                                    <span class="h-px flex-1 bg-line"></span>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-muted">{{ $message['day_label'] }}</span>
                                    <span class="h-px flex-1 bg-line"></span>
                                </div>
                            @endif

                            @if ($message['system'])
                                <div wire:key="message-{{ $message['id'] }}" class="my-3 flex justify-center">
                                    <div class="max-w-[85%] rounded-xl border border-line bg-surface px-3 py-2 text-center text-[11px] leading-relaxed text-muted shadow-sm">
                                        <p class="whitespace-pre-wrap break-words">{{ $message['body'] }}</p>
                                        <time class="mt-1 block text-[9px]">{{ $message['time'] }}</time>
                                    </div>
                                </div>
                            @else
                                <div wire:key="message-{{ $message['id'] }}" @class(['my-2 flex', 'justify-end' => $message['mine'], 'justify-start' => ! $message['mine']])>
                                    <div @class([
                                        'max-w-[min(85%,36rem)] rounded-2xl px-3.5 py-2.5 shadow-sm sm:px-4',
                                        'rounded-br-md bg-primary text-primary-foreground' => $message['mine'],
                                        'rounded-bl-md border border-line bg-surface text-txt' => ! $message['mine'],
                                    ])>
                                        @unless ($message['mine'])
                                            <p class="mb-1 text-[10px] font-extrabold text-primary">{{ $message['sender'] }}</p>
                                        @endunless
                                        <p class="whitespace-pre-wrap break-words text-[13px] leading-relaxed">{{ $message['body'] }}</p>
                                        <time @class([
                                            'mt-1 block text-right text-[9px]',
                                            'text-primary-foreground/70' => $message['mine'],
                                            'text-muted' => ! $message['mine'],
                                        ])>{{ $message['time'] }}</time>
                                    </div>
                                </div>
                            @endif
                        @empty
                            @if ($businessWorkspace)
                                <div class="grid h-full place-items-center">
                                    <x-ui.empty-state
                                        icon="inbox"
                                        :title="__('No messages yet')"
                                        :text="__('Send a friendly reply to start this conversation.')"
                                        compact
                                    />
                                </div>
                            @else
                                <div class="grid h-full place-items-center text-center">
                                    <div class="max-w-xs px-6">
                                        <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-primary-soft text-primary">
                                            <flux:icon.chat-bubble-left-right class="size-7" />
                                        </span>
                                        <p class="mt-4 text-sm font-extrabold text-txt">{{ __('No messages yet') }}</p>
                                        <p class="mt-1 text-[11px] leading-relaxed text-muted">{{ __('Start the conversation with a friendly message.') }}</p>
                                    </div>
                                </div>
                            @endif
                        @endforelse
                    </div>

                    @if ($active['compose_reason'])
                        <div class="shrink-0 border-t border-line bg-surface-2 p-4 text-center text-xs text-muted">
                            <flux:icon.lock-closed class="-mt-0.5 mr-1 inline size-3.5 text-primary" />
                            {{ $active['compose_reason'] }}
                        </div>
                    @else
                        <form wire:submit="send" class="shrink-0 border-t border-line p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                            <div class="flex items-end gap-2 rounded-2xl border border-line bg-surface-2 p-1.5 transition focus-within:border-primary focus-within:ring-4 focus-within:ring-primary/15">
                                <textarea
                                    wire:model="body"
                                    rows="1"
                                    maxlength="4000"
                                    placeholder="{{ $businessWorkspace ? __('Reply to your customer...') : __('Write a message...') }}"
                                    aria-label="{{ __('Message') }}"
                                    x-data
                                    x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'"
                                    x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }"
                                    x-on:message-sent.window="$el.style.height = 'auto'"
                                    class="max-h-36 min-h-10 flex-1 resize-none bg-transparent px-2 py-2 text-sm text-txt outline-none placeholder:text-muted"
                                ></textarea>
                                <button type="submit" wire:loading.attr="disabled" wire:target="send" class="btn btn-primary !min-h-10 !rounded-xl !p-2.5" aria-label="{{ __('Send') }}">
                                    <flux:icon.paper-airplane class="size-5" />
                                </button>
                            </div>
                            @error('body')
                                <p class="mt-1.5 px-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif
                @else
                    @if ($businessWorkspace)
                        <div class="grid flex-1 place-items-center px-5 py-8">
                            <x-ui.empty-state
                                icon="inbox"
                                :title="__('Customer conversations')"
                                :text="__('Select a customer conversation to review and reply.')"
                                class="w-full max-w-md"
                            >
                                <x-slot:action>
                                    <a
                                        href="{{ route('seller.orders.index') }}"
                                        wire:navigate
                                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                    >
                                        <flux:icon.cube class="size-4" />
                                        {{ __('Customer orders') }}
                                    </a>
                                    <a
                                        href="{{ route('seller.products.index') }}"
                                        wire:navigate
                                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line bg-surface-2 px-4 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                    >
                                        <flux:icon.shopping-bag class="size-4" />
                                        {{ __('Manage products') }}
                                    </a>
                                </x-slot:action>
                            </x-ui.empty-state>
                        </div>
                    @else
                        <div class="grid flex-1 place-items-center px-5 py-8 text-center">
                            <div class="w-full max-w-md p-6 sm:p-8">
                                <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-primary-soft text-primary">
                                    <flux:icon.chat-bubble-left-right class="size-9" />
                                </span>
                                <h2 class="mt-4 text-lg font-extrabold tracking-tight text-txt">{{ __('Your messages') }}</h2>
                                <p class="mx-auto mt-2 max-w-[320px] text-sm leading-relaxed text-muted">{{ __('Select a conversation, or open an order conversation from your order history.') }}</p>
                                <div class="mx-auto mt-6 grid max-w-[260px] grid-cols-1 gap-2">
                                    <a
                                        href="{{ route('marketplace.index') }}"
                                        wire:navigate
                                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                    >
                                        <flux:icon.squares-2x2 class="size-4" />
                                        {{ __('Browse marketplace') }}
                                    </a>
                                    <a
                                        href="{{ route('orders') }}"
                                        wire:navigate
                                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-line bg-surface-2 px-4 text-xs font-bold text-txt transition hover:border-primary/40 hover:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                    >
                                        <flux:icon.cube class="size-4" />
                                        {{ __('My orders') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </div>
</section>
