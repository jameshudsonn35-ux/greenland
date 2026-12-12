@php
    $nav = $header['nav'];
    $auth = $header['auth'];
    $search = $header['search'];
    $announcement = $header['announcement'];
@endphp

<a
    href="#main"
    class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[100] focus:rounded-xl focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-primary-foreground"
>
    {{ __('Skip to content') }}
</a>

@if ($announcement)
    <div
        x-data="{
            key: 'gl.announcement.{{ $announcement['id'] }}',
            dismissed: false,
            init() {
                try { this.dismissed = localStorage.getItem(this.key) === '1' } catch (e) {}
            },
            dismiss() {
                this.dismissed = true
                try { localStorage.setItem(this.key, '1') } catch (e) {}
            },
        }"
        x-show="! dismissed"
        x-cloak
        class="relative bg-primary-deep px-12 py-2 text-center text-xs font-semibold text-white/90 sm:text-sm"
    >
        <p>
            {{ __($announcement['message']) }}
            @if ($announcement['link_url'])
                <a href="{{ $announcement['link_url'] }}" class="ml-1 font-extrabold text-white underline underline-offset-4">
                    {{ __($announcement['link_label']) }}
                </a>
            @endif
        </p>

        @if ($announcement['dismissible'])
            <button
                type="button"
                x-on:click="dismiss()"
                aria-label="{{ __('Dismiss announcement') }}"
                class="absolute right-2 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-full text-white/80 hover:bg-white/10"
            >
                <flux:icon.x-mark class="size-4" />
            </button>
        @endif
    </div>
@endif

<div
    x-data="{ menu: null, drawer: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 8"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', drawer)"
    x-on:scroll.window.passive="scrolled = window.scrollY > 8"
    x-on:resize.window.debounce.150ms="if (window.innerWidth >= 1024 && drawer) $refs.drawer.close()"
    x-on:keydown.escape.window="menu = null"
    x-on:keydown.ctrl.k.window.prevent="$dispatch('gl-open-search')"
    x-on:keydown.meta.k.window.prevent="$dispatch('gl-open-search')"
    x-on:focusin.window="if (! $root.contains($event.target)) menu = null"
    x-on:pointerleave="menu = null"
    class="sticky top-0 z-40 px-3 pt-3 sm:px-5 lg:px-7"
>
    <header class="relative mx-auto max-w-content">
        <div
            x-bind:class="scrolled && 'shadow-lift'"
            class="flex h-14 items-center gap-2 rounded-2xl border border-line bg-surface/85 pl-4 pr-2 backdrop-blur-xl lg:h-topbar lg:pr-3"
        >
            <x-app-logo :name="$header['name']" :href="$header['home_url']" class="mr-2" />

            {{-- Desktop navigation --}}
            <nav aria-label="{{ __('Main') }}" class="hidden min-w-0 flex-1 lg:block" x-on:click.outside="menu = null">
                <ul class="flex items-center gap-0.5">
                    @foreach ($nav as $item)
                        @php
                            $linkClasses = 'inline-flex h-10 items-center gap-1.5 whitespace-nowrap rounded-xl px-3.5 text-sm font-bold';
                            $stateClasses = $item['active'] ? 'bg-primary-soft text-primary-ink' : 'text-muted hover:bg-surface-2 hover:text-txt';
                        @endphp

                        @if ($item['type'] === 'link')
                            <li x-on:pointerenter="$event.pointerType === 'mouse' && (menu = null)">
                                <a
                                    href="{{ $item['url'] }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    class="{{ $linkClasses }} {{ $stateClasses }}"
                                >
                                    {{ __($item['label']) }}
                                    @if ($item['badge'])
                                        <span class="rounded-full bg-primary px-1.5 py-0.5 text-[0.6rem] font-extrabold text-primary-foreground">{{ __($item['badge']) }}</span>
                                    @endif
                                </a>
                            </li>
                        @else
                            <li
                                @class(['relative' => $item['type'] === 'menu'])
                                x-on:pointerenter="$event.pointerType === 'mouse' && (menu = '{{ $item['id'] }}')"
                            >
                                <button
                                    type="button"
                                    aria-haspopup="true"
                                    aria-controls="gl-menu-{{ $item['id'] }}"
                                    x-bind:aria-expanded="menu === '{{ $item['id'] }}'"
                                    x-bind:class="menu === '{{ $item['id'] }}' && 'bg-surface-2 text-txt'"
                                    x-on:click="menu = menu === '{{ $item['id'] }}' ? null : '{{ $item['id'] }}'"
                                    x-on:keydown.arrow-down.prevent="menu = '{{ $item['id'] }}'; $nextTick(() => $el.parentElement.querySelector('[data-menu-panel] a')?.focus())"
                                    class="{{ $linkClasses }} {{ $stateClasses }}"
                                >
                                    {{ __($item['label']) }}
                                    <span class="grid" x-bind:class="menu === '{{ $item['id'] }}' && 'rotate-180'">
                                        <flux:icon.chevron-down class="size-4" />
                                    </span>
                                </button>

                                <div
                                    id="gl-menu-{{ $item['id'] }}"
                                    data-menu-panel
                                    x-show="menu === '{{ $item['id'] }}'"
                                    x-cloak
                                    @class([
                                        'absolute top-full z-10 pt-2',
                                        'inset-x-0' => $item['type'] === 'mega',
                                        'left-0 w-[min(27.5rem,calc(100vw-2rem))]' => $item['type'] === 'menu',
                                    ])
                                >
                                    <div
                                        @class([
                                            'rounded-3xl border border-line bg-surface shadow-lift',
                                            'grid gap-4 p-4' => $item['type'] === 'mega',
                                            'lg:grid-cols-[minmax(0,1fr)_18rem]' => $item['type'] === 'mega' && $item['menu']['feature'],
                                            'p-2' => $item['type'] === 'menu',
                                        ])
                                    >
                                        <ul
                                            @class([
                                                'grid content-start gap-0.5',
                                                'sm:grid-cols-2 xl:grid-cols-3' => $item['type'] === 'mega',
                                            ])
                                        >
                                            @foreach ($item['menu']['items'] as $entry)
                                                <li><x-layouts::public.menu-item :item="$entry" /></li>
                                            @endforeach
                                        </ul>

                                        @if ($item['type'] === 'mega' && $item['menu']['feature'])
                                            @php($feature = $item['menu']['feature'])
                                            <aside class="flex flex-col gap-3 rounded-3xl bg-primary-deep p-5 text-white">
                                                @if ($feature['chip'] !== '')
                                                    <span class="self-start rounded-full bg-white/15 px-2.5 py-1 text-[0.65rem] font-extrabold">{{ __($feature['chip']) }}</span>
                                                @endif
                                                <span class="grid size-11 place-items-center rounded-xl bg-white/10">
                                                    <flux:icon :name="$feature['icon']" class="size-6" />
                                                </span>
                                                <p class="text-lg font-extrabold leading-tight tracking-tight">{{ __($feature['title']) }}</p>
                                                @if ($feature['body'] !== '')
                                                    <p class="text-sm leading-relaxed text-white/70">{{ __($feature['body']) }}</p>
                                                @endif
                                                <a
                                                    href="{{ $feature['url'] }}"
                                                    class="mt-auto inline-flex h-10 items-center justify-center rounded-xl bg-white px-4 text-sm font-bold text-primary-deep hover:bg-white/90"
                                                >
                                                    {{ __($feature['cta_label']) }}
                                                </a>
                                            </aside>
                                        @endif

                                        @if ($item['type'] === 'mega' && $item['menu']['footer'] !== [])
                                            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t border-line px-2.5 pt-3 text-sm font-semibold text-muted lg:col-span-full">
                                                <span>
                                                    {{ __($item['menu']['footer_intro']) }}
                                                    <a href="{{ $item['menu']['footer'][0]['url'] }}" class="font-extrabold text-txt underline underline-offset-4">{{ __($item['menu']['footer'][0]['label']) }}</a>
                                                </span>
                                                @foreach (array_slice($item['menu']['footer'], 1) as $link)
                                                    <a href="{{ $link['url'] }}" class="font-extrabold text-txt underline underline-offset-4">{{ __($link['label']) }}</a>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if ($item['type'] === 'menu' && $item['menu']['cta'])
                                            <div class="mt-1 flex items-center justify-between gap-3 rounded-2xl bg-primary-soft px-4 py-3 text-sm font-bold">
                                                <span>{{ __($item['menu']['cta']['text']) }}</span>
                                                <flux:button :href="$item['menu']['cta']['url']" variant="primary" size="sm">{{ __($item['menu']['cta']['label']) }}</flux:button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>

            {{-- Desktop actions --}}
            <div class="ml-auto hidden items-center gap-1.5 lg:flex">
                @if ($search['enabled'])
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        x-on:click="$dispatch('gl-open-search')"
                        class="hidden h-10 min-w-48 items-center gap-2.5 rounded-xl border border-line bg-surface-2 pl-3 pr-2 text-sm font-semibold text-muted hover:border-primary xl:flex"
                    >
                        <flux:icon.magnifying-glass class="size-4" />
                        {{ __('Search Greenland') }}
                        <kbd
                            x-data
                            x-text="/Mac|iPhone|iPad/.test(navigator.platform) ? '⌘ K' : 'Ctrl K'"
                            class="ml-auto rounded-md border border-line bg-surface px-1.5 py-0.5 text-[0.65rem] font-bold"
                        >Ctrl K</kbd>
                    </button>
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        aria-label="{{ __('Search') }}"
                        x-on:click="$dispatch('gl-open-search')"
                        class="grid size-10 place-items-center rounded-xl text-muted hover:bg-surface-2 hover:text-txt xl:hidden"
                    >
                        <flux:icon.magnifying-glass class="size-5" />
                    </button>
                @endif

                <x-ui.theme-toggle class="text-muted hover:bg-surface-2 hover:text-txt" />

                <x-layouts::public.auth :auth="$auth" />
            </div>

            {{-- Mobile actions --}}
            <div class="ml-auto flex items-center gap-1 lg:hidden">
                @if ($search['enabled'])
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        aria-label="{{ __('Search') }}"
                        x-on:click="$dispatch('gl-open-search')"
                        class="grid size-10 place-items-center rounded-xl text-muted hover:bg-surface-2 hover:text-txt"
                    >
                        <flux:icon.magnifying-glass class="size-5" />
                    </button>
                @endif
                <button
                    type="button"
                    aria-controls="gl-drawer"
                    aria-label="{{ __('Open menu') }}"
                    x-bind:aria-expanded="drawer"
                    x-on:click="$refs.drawer.showModal(); drawer = true"
                    class="grid size-10 place-items-center rounded-xl text-muted hover:bg-surface-2 hover:text-txt"
                >
                    <flux:icon.bars-3 class="size-6" />
                </button>
            </div>
        </div>
    </header>

    <x-layouts::public.drawer :nav="$nav" :auth="$auth" :name="$header['name']" :home-url="$header['home_url']" />

    <x-layouts::public.search :search="$search" />
</div>