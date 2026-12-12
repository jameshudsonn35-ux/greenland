@props(['items' => []])

@php
    $terms = array_values(array_map(fn (array $item): string => $item['terms'], $items));
    $urls = array_values(array_map(fn (array $item): string => $item['url'], $items));
@endphp

<dialog
    x-data="{
        open: false,
        query: '',
        active: null,
        terms: @js($terms),
        urls: @js($urls),
        get visible() {
            const term = this.query.trim().toLowerCase()
            return this.terms.flatMap((candidate, index) => term === '' || candidate.includes(term) ? [index] : [])
        },
        show() {
            if (this.$refs.dialog.open) return
            this.$refs.dialog.showModal()
            this.open = true
            this.query = ''
            this.active = this.visible[0] ?? null
            this.$nextTick(() => this.$refs.input.focus())
        },
        move(step) {
            const visible = this.visible
            if (! visible.length) return
            const index = visible.indexOf(this.active)
            this.active = index === -1
                ? (step > 0 ? visible[0] : visible[visible.length - 1])
                : visible[(index + step + visible.length) % visible.length]
            this.$nextTick(() => this.$refs.results.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }))
        },
        go() {
            if (this.active !== null) window.location.href = this.urls[this.active]
        },
    }"
    x-ref="dialog"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
    x-on:app-open-search.window="show()"
    x-on:keydown.window="if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); show() }"
    x-on:close="open = false"
    x-on:click="if ($event.target === $refs.dialog) $refs.dialog.close()"
    aria-label="{{ __('Search your workspace') }}"
    class="fixed bottom-auto left-1/2 right-auto top-[max(8vh,calc(env(safe-area-inset-top)+0.75rem))] m-0 h-fit max-h-none w-[min(94vw,38rem)] max-w-none -translate-x-1/2 overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/50 backdrop:backdrop-blur-sm"
>
    <div class="flex items-center gap-3 border-b border-line px-4 py-3 text-muted">
        <x-lucide-search class="size-5 shrink-0" aria-hidden="true" />
        <input
            x-ref="input"
            type="search"
            x-model="query"
            x-on:input="$nextTick(() => active = visible[0] ?? null)"
            x-on:keydown.arrow-down.prevent="move(1)"
            x-on:keydown.arrow-up.prevent="move(-1)"
            x-on:keydown.enter.prevent="go()"
            role="combobox"
            aria-expanded="true"
            aria-controls="app-search-results"
            aria-autocomplete="list"
            aria-label="{{ __('Search services, pages and account tools') }}"
            placeholder="{{ __('Search your account, services and help') }}"
            autocomplete="off"
            spellcheck="false"
            class="min-w-0 flex-1 bg-transparent text-base font-semibold text-txt outline-none placeholder:text-muted"
        >
        <button type="button" aria-label="{{ __('Close search') }}" x-on:click="$refs.dialog.close()" class="grid size-9 place-items-center rounded-xl hover:bg-surface-2 hover:text-txt">
            <x-lucide-x class="size-5" aria-hidden="true" />
        </button>
    </div>

    <div id="app-search-results" x-ref="results" role="listbox" aria-label="{{ __('Search results') }}" class="max-h-[min(58vh,27rem)] overflow-y-auto p-2">
        @foreach ($items as $index => $item)
            <a
                href="{{ $item['url'] }}"
                wire:navigate
                role="option"
                x-show="visible.includes({{ $index }})"
                x-on:mouseenter="active = {{ $index }}"
                x-bind:aria-selected="active === {{ $index }}"
                x-bind:data-active="active === {{ $index }}"
                x-bind:class="active === {{ $index }} && 'bg-surface-2 ring-2 ring-primary/40'"
                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
            >
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[17px]" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-xs font-extrabold text-txt">{{ __($item['label']) }}</span>
                    <span class="mt-0.5 block truncate text-[10px] font-medium text-muted">{{ __($item['workspace']) }} · {{ __($item['group']) }} · {{ __($item['description']) }}</span>
                </span>
                <x-lucide-arrow-up-right class="size-4 shrink-0 text-muted" aria-hidden="true" />
            </a>
        @endforeach

        <p x-show="visible.length === 0" x-cloak class="px-4 py-8 text-center text-sm font-semibold text-muted">
            {{ __('Nothing found. Try a different search term.') }}
        </p>
        @if ($items === [])
            <p class="px-4 py-8 text-center text-sm font-semibold text-muted">{{ __('No workspace destinations are available yet.') }}</p>
        @endif
    </div>

    <div class="hidden gap-4 border-t border-line px-4 py-2.5 text-xs font-semibold text-muted sm:flex">
        <span>↑ ↓ {{ __('to move') }}</span>
        <span>{{ __('Enter to open') }}</span>
        <span>{{ __('Esc to close') }}</span>
        <span class="ml-auto">Ctrl K</span>
    </div>
</dialog>
