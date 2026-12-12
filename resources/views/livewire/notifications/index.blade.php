@php
    $targets = 'setFilter,setCategory,gotoPage,nextPage,previousPage,setPage';
    $filtered = $unreadOnly || $activeCategory !== null;
@endphp

<div class="space-y-6 lg:space-y-7" wire:poll.60s.visible>

    {{-- ───────── Header ───────── --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ __('Notifications') }}</h1>
            <p class="mt-1 text-sm text-muted">
                @if ($unreadCount > 0)
                    {{ trans_choice(':count unread notification|:count unread notifications', $unreadCount) }}
                    <span class="mx-1 opacity-40" aria-hidden="true">·</span>
                @endif
                {{ __('Everything about your account, in one place.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllAsRead"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-xs font-extrabold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                >
                    <flux:icon.check class="size-4" />
                    {{ __('Mark all read') }}
                </button>
            @endif

            @if ($totalCount > 0)
                <button
                    type="button"
                    x-on:click="$flux.modal('clear-all-notifications').show()"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-danger/25 bg-danger-soft/50 px-4 text-xs font-extrabold text-danger transition hover:bg-danger-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger/30"
                >
                    <flux:icon.trash class="size-4" />
                    {{ __('Clear all') }}
                </button>
            @endif
        </div>
    </div>

    {{-- ───────── Filters ───────── --}}
    <div class="space-y-3">
        <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-surface-2 p-1" role="group" aria-label="{{ __('Show') }}">
            <button
                type="button"
                wire:click="setFilter('all')"
                aria-pressed="{{ $unreadOnly ? 'false' : 'true' }}"
                @class([
                    'rounded-lg px-3.5 py-2 text-xs font-bold transition',
                    'bg-surface text-txt shadow-sm' => ! $unreadOnly,
                    'text-muted hover:text-txt' => $unreadOnly,
                ])
            >{{ __('All') }}</button>

            <button
                type="button"
                wire:click="setFilter('unread')"
                aria-pressed="{{ $unreadOnly ? 'true' : 'false' }}"
                @class([
                    'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition',
                    'bg-surface text-txt shadow-sm' => $unreadOnly,
                    'text-muted hover:text-txt' => ! $unreadOnly,
                ])
            >
                {{ __('Unread') }}
                @if ($unreadCount > 0)
                    <span class="grid h-4 min-w-4 place-items-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>
        </div>

        <div class="no-scrollbar -mx-1 overflow-x-auto px-1">
            <div class="flex w-max items-center gap-2" role="group" aria-label="{{ __('Category') }}">
                <button
                    type="button"
                    wire:click="setCategory('')"
                    aria-pressed="{{ $activeCategory === null ? 'true' : 'false' }}"
                    @class([
                        'whitespace-nowrap rounded-full border px-3.5 py-1.5 text-xs font-semibold transition',
                        'border-primary bg-primary text-primary-foreground' => $activeCategory === null,
                        'border-line bg-surface text-muted hover:border-primary hover:text-txt' => $activeCategory !== null,
                    ])
                >{{ __('All types') }}</button>

                @foreach ($categories as $option)
                    <button
                        type="button"
                        wire:key="cat-{{ $option->value }}"
                        wire:click="setCategory('{{ $option->value }}')"
                        aria-pressed="{{ $activeCategory === $option ? 'true' : 'false' }}"
                        @class([
                            'whitespace-nowrap rounded-full border px-3.5 py-1.5 text-xs font-semibold transition',
                            'border-primary bg-primary text-primary-foreground' => $activeCategory === $option,
                            'border-line bg-surface text-muted hover:border-primary hover:text-txt' => $activeCategory !== $option,
                        ])
                    >{{ $option->label() }}</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ───────── List ───────── --}}
    <section
        aria-label="{{ __('Notifications') }}"
        class="transition-opacity duration-200"
        wire:loading.class="opacity-60"
        wire:target="{{ $targets }}"
    >
        @if ($notifications->isEmpty())
            <div class="rounded-2xl border border-line bg-surface px-6 py-16 text-center">
                <span class="mx-auto mb-4 grid size-14 place-items-center rounded-2xl bg-primary-soft text-primary-ink">
                    <flux:icon.bell-slash class="size-7" />
                </span>

                @if ($unreadOnly)
                    <h3 class="text-base font-bold">{{ __('You’re all caught up') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-sm text-sm leading-relaxed text-muted">{{ __('There are no unread notifications.') }}</p>
                @elseif ($filtered)
                    <h3 class="text-base font-bold">{{ __('Nothing in this category') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-sm text-sm leading-relaxed text-muted">{{ __('Try another category or show everything.') }}</p>
                @else
                    <h3 class="text-base font-bold">{{ __('No notifications yet') }}</h3>
                    <p class="mx-auto mt-1.5 max-w-sm text-sm leading-relaxed text-muted">{{ __('We’ll let you know when something happens on your account.') }}</p>
                @endif

                @if ($filtered)
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                        <flux:button size="sm" wire:click="setFilter('all')">{{ __('Show all') }}</flux:button>
                        @if ($activeCategory !== null)
                            <flux:button size="sm" variant="ghost" wire:click="setCategory('')">{{ __('All types') }}</flux:button>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface">
                @foreach ($notifications as $item)
                    <x-notifications.item :item="$item" wire:key="n-{{ $item->id }}" />
                @endforeach
            </ul>

            @if ($notifications->hasPages())
                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs text-muted">
                        {{ __('Showing :from–:to of :total', ['from' => $notifications->firstItem(), 'to' => $notifications->lastItem(), 'total' => $notifications->total()]) }}
                    </p>
                    <div class="flex gap-2">
                        <flux:button size="sm" icon="chevron-left" wire:click="previousPage" :disabled="$notifications->onFirstPage()">{{ __('Previous') }}</flux:button>
                        <flux:button size="sm" icon:trailing="chevron-right" wire:click="nextPage" :disabled="! $notifications->hasMorePages()">{{ __('Next') }}</flux:button>
                    </div>
                </div>
            @endif
        @endif
    </section>

    {{-- ───────── Confirm: delete one ───────── --}}
    <flux:modal name="delete-notification" class="min-w-[22rem] max-w-md rounded-3xl border border-line bg-surface text-txt shadow-lift">
        <div class="space-y-6">
            <div class="flex items-start gap-3.5">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-danger-soft text-danger-ink">
                    <flux:icon.trash class="size-5" />
                </span>
                <div class="min-w-0 pt-0.5">
                    <flux:heading size="lg" class="font-extrabold tracking-tight">{{ __('Delete notification') }}</flux:heading>
                    <flux:text class="mt-2 text-sm leading-relaxed">{{ __('This notification will be permanently removed from your account. This cannot be undone.') }}</flux:text>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="outline" class="rounded-xl border-line bg-surface-2 px-4 font-bold text-txt hover:bg-surface">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" icon="trash" class="rounded-xl px-4 font-extrabold" wire:click="confirmDelete">{{ __('Delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- ───────── Confirm: clear all ───────── --}}
    <flux:modal name="clear-all-notifications" class="min-w-[22rem] max-w-md rounded-3xl border border-line bg-surface text-txt shadow-lift">
        <div class="space-y-6">
            <div class="flex items-start gap-3.5">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-danger-soft text-danger-ink">
                    <flux:icon.trash class="size-5" />
                </span>
                <div class="min-w-0 pt-0.5">
                    <flux:heading size="lg" class="font-extrabold tracking-tight">{{ __('Clear all notifications') }}</flux:heading>
                    <flux:text class="mt-2 text-sm leading-relaxed">
                        {{ trans_choice('{1} This will permanently remove your 1 notification. This cannot be undone.|[2,*] This will permanently remove all :count of your notifications. This cannot be undone.', $totalCount) }}
                    </flux:text>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="outline" class="rounded-xl border-line bg-surface-2 px-4 font-bold text-txt hover:bg-surface">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" icon="trash" class="rounded-xl px-4 font-extrabold" wire:click="clearAll">{{ __('Clear all') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>