<?php

use App\Models\MarketplaceConversation;
use App\Models\Order;
use App\Models\User;
use App\Support\Navigation\AppShellNavigation;
use App\Support\Navigation\UnreadMessageCounter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $workspace = 'personal';

    public function mount(): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        $workspace = (string) session('app.workspace', 'personal');

        if (! in_array($workspace, ['personal', 'business'], true) || ($workspace === 'business' && ! $user->is_seller)) {
            $workspace = 'personal';
        }

        $this->workspace = $workspace;
        session()->put('app.workspace', $workspace);
    }

    public function switchWorkspace(string $workspace): void
    {
        abort_unless(in_array($workspace, ['personal', 'business'], true), 422);

        $user = auth()->user();

        abort_unless($user instanceof User, 401);
        abort_unless($workspace !== 'business' || $user->is_seller, 403);

        $this->workspace = $workspace;
        session()->put('app.workspace', $workspace);
    }

    #[Computed]
    public function navigationGroups(): array
    {
        return app(AppShellNavigation::class)->groups($this->workspace);
    }

    /**
     * @return list<array{title: string, preview: string, count: int, url: string, timestamp: int}>
     */
    #[Computed]
    public function unreadMessages(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $marketplaceMessages = MarketplaceConversation::query()
            ->where(function (Builder $participants) use ($user): void {
                $participants->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->where('status', 'active')
            ->whereHas('messages', UnreadMessageCounter::marketplaceUnreadConstraint($user))
            ->withCount(['messages as unread_count' => UnreadMessageCounter::marketplaceUnreadConstraint($user)])
            ->with([
                'buyer:id,name',
                'seller:id,name',
                'messages' => fn (HasMany $messages): HasMany => $messages->whereNull('deleted_at')->reorder()->latest('id')->limit(1),
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (MarketplaceConversation $conversation) use ($user): array {
                $lastMessage = $conversation->messages->first();
                $otherUser = (int) $conversation->buyer_id === $user->id
                    ? $conversation->seller
                    : $conversation->buyer;

                return [
                    'title' => (string) ($otherUser?->name ?? __('Marketplace conversation')),
                    'preview' => Str::limit((string) ($lastMessage?->body ?? ''), 64),
                    'count' => (int) $conversation->unread_count,
                    'url' => saferoute('marketplace.conversations.show', [$conversation->public_id]),
                    'timestamp' => $lastMessage?->created_at?->getTimestamp() ?? 0,
                ];
            });

        $orderMessages = Order::query()
            ->where(function (Builder $participants) use ($user): void {
                $participants->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->whereHas('messages', UnreadMessageCounter::orderUnreadConstraint($user))
            ->withCount(['messages as unread_count' => UnreadMessageCounter::orderUnreadConstraint($user)])
            ->with([
                'messages' => fn (HasMany $messages): HasMany => $messages->whereNull('deleted_at')
                    ->where('is_internal', false)
                    ->reorder()
                    ->latest('id')
                    ->limit(1),
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (Order $order): array {
                $lastMessage = $order->messages->first();

                return [
                    'title' => __('Order #:id', ['id' => $order->getKey()]),
                    'preview' => Str::limit((string) ($lastMessage?->body ?? ''), 64),
                    'count' => (int) $order->unread_count,
                    'url' => saferoute('orders.show', [$order->getKey()]),
                    'timestamp' => $lastMessage?->created_at?->getTimestamp() ?? 0,
                ];
            });

        return $marketplaceMessages
            ->concat($orderMessages)
            ->sortByDesc('timestamp')
            ->take(5)
            ->values()
            ->all();
    }

};
?>

@php
$user = auth()->user();
$isSeller = $user instanceof User && $user->is_seller;
$navigationItems = collect($this->navigationGroups)
    ->flatMap(fn (array $group): array => $group['items'])
    ->keyBy('route');
$mobileNavRoutes = $workspace === 'business'
    ? ['seller.dashboard', 'seller.products.index']
    : ['dashboard', 'marketplace.index'];
$mobileNavigationItems = collect($mobileNavRoutes)
    ->map(fn (string $route): mixed => $navigationItems->get($route))
    ->filter(fn (mixed $item): bool => is_array($item) && $item['available'])
    ->values();
$mobileQuickActionRoutes = $workspace === 'business'
    ? ['seller.products.index', 'seller.orders.index', 'seller.conversations.index', 'seller.wallet']
    : ['orders', 'messages', 'wallet', 'support.index'];
$mobileQuickActions = collect($this->navigationGroups)
    ->flatMap(fn (array $group): array => $group['items'])
    ->filter(fn (array $item): bool => in_array($item['route'], $mobileQuickActionRoutes, true) && $item['available'])
    ->values();
$onboardingUrl = saferoute('seller.onboarding');
@endphp

<div class="contents" x-on:app-workspace-switch.window="$wire.switchWorkspace($event.detail.workspace)">
    <div
        x-show="drawerOpen"
        x-cloak
        x-transition.opacity
        x-on:click="drawerOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[2px] lg:hidden"
        aria-hidden="true"
    ></div>

    <aside
        id="app-sidebar"
        x-bind:class="drawerOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        x-on:keydown.escape.window="drawerOpen = false"
        class="fixed inset-y-0 left-0 z-50 flex h-dvh w-[min(88vw,19rem)] flex-col border-r border-line bg-surface shadow-lift transition-transform duration-300 lg:sticky lg:top-0 lg:h-dvh lg:w-auto lg:translate-x-0 lg:shadow-none"
        aria-label="{{ __('Application navigation') }}"
    >
        <div class="flex h-[var(--topbar-height)] shrink-0 items-center justify-between border-b border-line px-4">
            <x-app-logo :href="saferoute('dashboard')" with-name size="md" class="min-w-0 text-txt" />
            <button
                type="button"
                x-on:click="drawerOpen = false"
                class="grid size-10 place-items-center rounded-xl text-muted transition hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 lg:hidden"
                aria-label="{{ __('Close navigation') }}"
            >
                <x-lucide-x class="size-5" aria-hidden="true" />
            </button>
        </div>

        <div class="shrink-0 border-b border-line p-3">
            <div class="grid {{ $isSeller ? 'grid-cols-2' : 'grid-cols-1' }} gap-1 rounded-2xl bg-surface-2 p-1" role="group" aria-label="{{ __('Choose workspace') }}">
                <button
                    type="button"
                    wire:click="switchWorkspace('personal')"
                    @class([
                        'flex min-h-10 items-center justify-center gap-2 rounded-xl px-2 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                        'bg-surface text-primary shadow-soft' => $workspace === 'personal',
                        'text-muted hover:text-txt' => $workspace !== 'personal',
                    ])
                    aria-pressed="{{ $workspace === 'personal' ? 'true' : 'false' }}"
                >
                    <x-lucide-user-round class="size-4" aria-hidden="true" />
                    <span>{{ __('Personal') }}</span>
                </button>

                @if ($isSeller)
                    <button
                        type="button"
                        wire:click="switchWorkspace('business')"
                        @class([
                            'flex min-h-10 items-center justify-center gap-2 rounded-xl px-2 text-xs font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                            'bg-surface text-primary shadow-soft' => $workspace === 'business',
                            'text-muted hover:text-txt' => $workspace !== 'business',
                        ])
                        aria-pressed="{{ $workspace === 'business' ? 'true' : 'false' }}"
                    >
                        <x-lucide-briefcase-business class="size-4" aria-hidden="true" />
                        <span>{{ __('Business') }}</span>
                    </button>
                @endif
            </div>

        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-2">
            <livewire:app-wallet-summary :workspace="$workspace" :key="'app-wallet-'.$workspace" />

            <nav class="mt-4 space-y-2" aria-label="{{ __('Workspace navigation') }}">
                @foreach ($this->navigationGroups as $group)
                    <section
                        x-data="{ open: @js($group['active']) }"
                        class="overflow-hidden rounded-2xl border border-line/70 bg-surface transition-colors"
                        aria-label="{{ __($group['title']) }}"
                    >
                        <button
                            type="button"
                            x-on:click="open = ! open"
                            x-bind:aria-expanded="open.toString()"
                            aria-expanded="{{ $group['active'] ? 'true' : 'false' }}"
                            aria-controls="app-nav-group-{{ $loop->index }}"
                            @class([
                                'group flex w-full items-center gap-2.5 px-3 py-2.5 text-left transition hover:bg-surface-2',
                                'bg-surface-2/70' => $group['active'],
                            ])
                        >
                            <span @class([
                                'grid size-8 shrink-0 place-items-center rounded-xl transition-colors',
                                'bg-primary/10 text-primary' => $group['active'],
                                'bg-surface-2 text-muted group-hover:text-primary' => ! $group['active'],
                            ])>
                                <x-dynamic-component :component="'lucide-'.$group['icon']" class="size-[17px]" aria-hidden="true" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-extrabold text-txt">{{ __($group['title']) }}</span>
                                <span class="mt-0.5 block truncate text-[10px] leading-snug text-muted">{{ __($group['description'] ?: trans_choice(':count destination|:count destinations', count($group['items']), ['count' => count($group['items'])])) }}</span>
                            </span>
                            @if ($group['active'])
                                <span class="size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                            @endif
                            <x-lucide-chevron-down class="size-4 shrink-0 text-muted transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" aria-hidden="true" />
                        </button>

                        <div id="app-nav-group-{{ $loop->index }}" x-show="open" x-cloak x-transition.opacity.duration.150ms class="px-2 pb-2">
                            <div class="ml-3 border-l border-line pl-2">
                                <ul class="space-y-1">
                                    @foreach ($group['items'] as $item)
                                        <li>
                                            @if ($item['available'])
                                                <a
                                                    href="{{ $item['url'] }}"
                                                    wire:navigate
                                                    x-on:click="$dispatch('app-drawer-close')"
                                                    @if ($item['active']) aria-current="page" @endif
                                                    @class([
                                                        'group flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 py-2 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40',
                                                        'bg-primary/10 text-primary ring-1 ring-primary/15' => $item['active'],
                                                        'text-muted hover:bg-surface-2 hover:text-txt' => ! $item['active'],
                                                    ])
                                                    title="{{ __($item['description']) }}"
                                                >
                                                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[17px] shrink-0" aria-hidden="true" />
                                                    <span class="min-w-0 flex-1 truncate text-xs font-bold">{{ __($item['label']) }}</span>
                                                    @if ($item['badge'])
                                                        <span class="rounded-full bg-primary/10 px-2 py-0.5 text-[9px] font-extrabold text-primary">{{ __($item['badge']) }}</span>
                                                    @endif
                                                </a>
                                            @else
                                                <div
                                                    class="flex min-h-10 items-center gap-2.5 rounded-xl px-2.5 py-2 text-muted/70"
                                                    aria-disabled="true"
                                                    title="{{ __('This destination is not available yet.') }}"
                                                >
                                                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[17px] shrink-0" aria-hidden="true" />
                                                    <span class="min-w-0 flex-1 truncate text-xs font-bold">{{ __($item['label']) }}</span>
                                                    <span class="shrink-0 rounded-full border border-line bg-surface-2 px-1.5 py-0.5 text-[8px] font-extrabold uppercase tracking-wide text-muted">{{ __('Soon') }}</span>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </section>
                @endforeach
            </nav>

            @if ($this->unreadMessages !== [])
                <section class="mt-5 border-t border-line pt-4" aria-labelledby="unread-messages-heading">
                    <div class="flex items-center justify-between px-2">
                        <h2 id="unread-messages-heading" class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-txt">{{ __('Unread messages') }}</h2>
                        <span class="rounded-full bg-primary px-2 py-0.5 text-[9px] font-extrabold text-white">{{ collect($this->unreadMessages)->sum('count') }}</span>
                    </div>
                    <ul class="mt-2 space-y-1.5">
                        @foreach ($this->unreadMessages as $message)
                            <li>
                                @if ($message['url'] !== '#')
                                    <a href="{{ $message['url'] }}" wire:navigate x-on:click="$dispatch('app-drawer-close')" class="flex gap-2.5 rounded-xl p-2 transition hover:bg-surface-2">
                                @else
                                    <div class="flex gap-2.5 rounded-xl p-2" aria-disabled="true">
                                @endif
                                    <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                                        <x-lucide-message-circle class="size-4" aria-hidden="true" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="truncate text-[11px] font-extrabold text-txt">{{ $message['title'] }}</span>
                                            <span class="shrink-0 rounded-full bg-primary/10 px-1.5 py-0.5 text-[9px] font-extrabold text-primary">{{ $message['count'] }}</span>
                                        </span>
                                        <span class="mt-0.5 block truncate text-[10px] font-medium text-muted">{{ $message['preview'] }}</span>
                                    </span>
                                @if ($message['url'] !== '#')
                                    </a>
                                @else
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (! $isSeller)
                <section class="mt-5 rounded-2xl border border-primary/20 bg-primary/5 p-3.5">
                    <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                        <x-lucide-store class="size-4" aria-hidden="true" />
                    </span>
                    <h2 class="mt-2 text-sm font-extrabold text-txt">{{ __('Grow with Greenland') }}</h2>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">{{ __('Open a seller workspace to list services, manage orders and receive earnings.') }}</p>
                    <a href="{{ saferoute('seller.onboarding') }}" wire:navigate x-on:click="$dispatch('app-drawer-close')" class="mt-3 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xl bg-primary px-3 text-xs font-extrabold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ __('Explore selling') }}
                        <x-lucide-arrow-up-right class="size-3.5" aria-hidden="true" />
                    </a>
                </section>
            @else
                <section class="mt-5 rounded-2xl border border-primary/20 bg-primary/5 p-3.5">
                    <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                        <x-lucide-message-circle class="size-4" aria-hidden="true" />
                    </span>
                    <h2 class="mt-2 text-sm font-extrabold text-txt">{{ __('Business support') }}</h2>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">{{ __('Get help with your shop, orders, or payouts from our support team.') }}</p>
                    <a href="{{ saferoute('support.index') }}" wire:navigate x-on:click="$dispatch('app-drawer-close')" class="mt-3 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xl bg-primary px-3 text-xs font-extrabold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ __('Contact support') }}
                        <x-lucide-arrow-up-right class="size-3.5" aria-hidden="true" />
                    </a>
                </section>
            @endif
        </div>
    </aside>

    <nav
        x-data="{ open: false }"
        x-on:keydown.escape.window="open = false"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface/95 px-2 pb-[env(safe-area-inset-bottom)] pt-1.5 shadow-soft lg:hidden"
        aria-label="{{ __('Mobile navigation') }}"
    >
        <div class="mx-auto grid max-w-lg grid-cols-5 items-center gap-1">
            @foreach ($mobileNavigationItems as $item)
                <a
                    href="{{ $item['url'] }}"
                    wire:navigate
                    @if ($item['active']) aria-current="page" @endif
                    @class([
                        'flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl transition',
                        'bg-primary/10 text-primary' => $item['active'],
                        'text-muted hover:bg-surface-2 hover:text-primary' => ! $item['active'],
                    ])
                >
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[18px]" aria-hidden="true" />
                    <span class="text-[9px] font-extrabold">{{ $item['label'] }}</span>
                </a>
            @endforeach

            <div class="relative flex justify-center">
                <button
                    type="button"
                    x-on:click="open = ! open"
                    x-bind:aria-expanded="open.toString()"
                    aria-haspopup="menu"
                    aria-label="{{ __('Quick actions') }}"
                    class="-mt-6 grid size-12 place-items-center rounded-2xl text-white shadow-lg shadow-primary/30 transition active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                    style="background: linear-gradient(135deg, var(--primary), var(--primary-hover))"
                >
                    <span x-bind:class="open ? 'rotate-45' : ''" class="transition-transform duration-200">
                        <x-lucide-plus class="size-6" aria-hidden="true" />
                    </span>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    x-transition.opacity.duration.150ms
                    x-on:click="open = false"
                    class="fixed inset-0 z-30 bg-black/30"
                ></div>

                <div
                    x-show="open"
                    x-cloak
                    role="menu"
                    aria-label="{{ __('Quick actions') }}"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0 translate-y-2"
                    class="absolute bottom-full left-1/2 z-50 mb-3 w-60 max-w-[calc(100vw-1rem)] -translate-x-1/2 rounded-2xl border border-line bg-surface p-1.5 shadow-lift"
                >
                    @foreach ($mobileQuickActions as $action)
                        <a
                            href="{{ $action['url'] }}"
                            wire:navigate
                            role="menuitem"
                            x-on:click="open = false"
                            @class([
                                'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold transition',
                                'bg-primary/10 text-primary' => $loop->first,
                                'text-muted hover:bg-surface-2 hover:text-txt' => ! $loop->first,
                            ])
                        >
                            <span class="text-primary">
                                <x-dynamic-component :component="'lucide-'.$action['icon']" class="size-4" aria-hidden="true" />
                            </span>
                            <span class="flex-1">{{ $action['label'] }}</span>
                            @if ($loop->first)
                                <x-lucide-chevron-right class="size-3.5" aria-hidden="true" />
                            @endif
                        </a>
                    @endforeach

                    @unless ($isSeller)
                        @if ($onboardingUrl !== '#')
                            <div class="my-1 h-px bg-line"></div>
                            <a
                                href="{{ $onboardingUrl }}"
                                wire:navigate
                                role="menuitem"
                                x-on:click="open = false"
                                class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold text-muted transition hover:bg-surface-2 hover:text-txt"
                            >
                                <span class="text-primary"><x-lucide-store class="size-4" aria-hidden="true" /></span>
                                <span class="flex-1">{{ __('Explore selling') }}</span>
                                <x-lucide-chevron-right class="size-3.5" aria-hidden="true" />
                            </a>
                        @endif
                    @endunless
                </div>
            </div>

            <button
                type="button"
                x-on:click="$dispatch('app-open-search')"
                class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-muted transition hover:bg-surface-2 hover:text-primary"
            >
                <x-lucide-search class="size-[18px]" aria-hidden="true" />
                <span class="text-[9px] font-extrabold">{{ __('Search') }}</span>
            </button>

            <button
                type="button"
                x-on:click="$dispatch('app-open-drawer')"
                class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-muted transition hover:bg-surface-2 hover:text-primary"
            >
                <x-lucide-menu class="size-[18px]" aria-hidden="true" />
                <span class="text-[9px] font-extrabold">{{ __('More') }}</span>
            </button>
        </div>
    </nav>
</div>
