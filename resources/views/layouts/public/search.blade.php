@props(['search'])

@if ($search['enabled'])
    <dialog
        x-data="{
            open: false,
            q: '',
            active: null,
            terms: @js($search['terms']),
            urls: @js($search['urls']),
            get visible() {
                const t = this.q.trim().toLowerCase()
                return this.terms.flatMap((term, i) => (t === '' || term.includes(t)) ? [i] : [])
            },
            show() {
                if (this.$refs.box.open) return
                this.$refs.box.showModal()
                this.open = true
                this.q = ''
                this.active = this.visible[0] ?? null
            },
            move(step) {
                const v = this.visible
                if (! v.length) return
                const at = v.indexOf(this.active)
                this.active = at === -1
                    ? (step > 0 ? v[0] : v[v.length - 1])
                    : v[(at + step + v.length) % v.length]
                this.$nextTick(() => this.$refs.list.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }))
            },
            go() {
                if (this.active !== null) window.location.href = this.urls[this.active]
            },
        }"
        x-ref="box"
        x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
        x-on:gl-open-search.window="show()"
        x-on:close="open = false"
        x-on:click="if ($event.target === $refs.box) $refs.box.close()"
        aria-label="{{ __('Search Greenland') }}"
        class="fixed bottom-auto left-1/2 right-auto top-[max(8vh,calc(env(safe-area-inset-top)+0.75rem))] m-0 h-fit max-h-none w-[min(94vw,36rem)] max-w-none -translate-x-1/2 overflow-hidden rounded-3xl border border-line bg-surface p-0 text-txt shadow-lift backdrop:bg-black/50 backdrop:backdrop-blur-sm"
    >
        <div class="flex items-center gap-3 border-b border-line px-4 py-3 text-muted">
            <flux:icon.magnifying-glass class="size-5 shrink-0" />
            <input
                type="search"
                x-model="q"
                x-on:input="$nextTick(() => active = visible[0] ?? null)"
                x-on:keydown.arrow-down.prevent="move(1)"
                x-on:keydown.arrow-up.prevent="move(-1)"
                x-on:keydown.enter.prevent="go()"
                role="combobox"
                aria-expanded="true"
                aria-controls="gl-search-results"
                aria-autocomplete="list"
                aria-label="{{ __('Search') }}"
                placeholder="{{ __('Search services, pages and help') }}"
                autocomplete="off"
                spellcheck="false"
                autofocus
                class="min-w-0 flex-1 bg-transparent text-base font-semibold text-txt outline-none placeholder:text-muted"
            >
            <button
                type="button"
                aria-label="{{ __('Close search') }}"
                x-on:click="$refs.box.close()"
                class="grid size-9 place-items-center rounded-xl hover:bg-surface-2 hover:text-txt"
            >
                <flux:icon.x-mark class="size-5" />
            </button>
        </div>

        <div id="gl-search-results" x-ref="list" role="listbox" aria-label="{{ __('Results') }}" class="max-h-[min(52vh,24rem)] overflow-y-auto p-2">
            @foreach ($search['groups'] as $group)
                <div x-show="@js($group['ids']).some((i) => visible.includes(i))">
                    <p class="px-2.5 pb-1 pt-3 text-xs font-extrabold text-muted">{{ __($group['label']) }}</p>

                    @foreach ($group['items'] as $item)
                        <x-layouts::public.menu-item
                            :item="$item"
                            id="gl-search-option-{{ $item['idx'] }}"
                            role="option"
                            x-show="visible.includes({{ $item['idx'] }})"
                            x-on:mouseenter="active = {{ $item['idx'] }}"
                            x-bind:aria-selected="active === {{ $item['idx'] }}"
                            x-bind:data-active="active === {{ $item['idx'] }}"
                            x-bind:class="active === {{ $item['idx'] }} && 'bg-surface-2 ring-2 ring-primary/40'"
                        />
                    @endforeach
                </div>
            @endforeach

            <p x-show="visible.length === 0" x-cloak class="px-4 py-8 text-center text-sm font-semibold text-muted">
                {{ __('Nothing found. Try a service name like eSIM or gift cards.') }}
            </p>
        </div>

        <div class="hidden gap-4 border-t border-line px-4 py-2.5 text-xs font-semibold text-muted sm:flex">
            <span>↑ ↓ {{ __('to move') }}</span>
            <span>{{ __('Enter to open') }}</span>
            <span>{{ __('Esc to close') }}</span>
        </div>
    </dialog>
@endif