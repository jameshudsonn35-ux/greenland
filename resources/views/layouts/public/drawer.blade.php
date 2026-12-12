@props(['nav', 'auth', 'name', 'homeUrl'])

<dialog
    x-ref="drawer"
    id="gl-drawer"
    aria-label="{{ __('Menu') }}"
    x-on:close="drawer = false"
    x-on:click="if ($event.target === $refs.drawer) $refs.drawer.close()"
    class="fixed inset-y-0 right-0 m-0 ml-auto h-dvh max-h-none w-[min(92vw,25rem)] max-w-none overflow-hidden border-l border-line bg-surface p-0 text-txt backdrop:bg-black/50 backdrop:backdrop-blur-sm"
>
    <div class="flex h-full flex-col pt-safe">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <x-app-logo :name="$name" :href="$homeUrl" />
            <div class="flex items-center gap-1">
                <x-ui.theme-toggle class="text-muted hover:bg-surface-2 hover:text-txt" />
                <button
                    type="button"
                    aria-label="{{ __('Close menu') }}"
                    x-on:click="$refs.drawer.close()"
                    class="grid size-10 place-items-center rounded-xl text-muted hover:bg-surface-2 hover:text-txt"
                >
                    <flux:icon.x-mark class="size-6" />
                </button>
            </div>
        </div>

        <nav aria-label="{{ __('Mobile') }}" class="flex-1 overflow-y-auto overscroll-contain px-4 py-2">
            @foreach ($nav as $item)
                @if ($item['type'] === 'link')
                    <a
                        href="{{ $item['url'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @class([
                            'flex min-h-13 items-center justify-between border-b border-line px-1 text-base font-extrabold',
                            'text-primary' => $item['active'],
                        ])
                    >
                        <span class="flex items-center gap-2">
                            {{ __($item['label']) }}
                            @if ($item['badge'])
                                <span class="rounded-full bg-primary px-1.5 py-0.5 text-[0.6rem] font-extrabold text-primary-foreground">{{ __($item['badge']) }}</span>
                            @endif
                        </span>
                        <flux:icon.arrow-right class="size-4.5 text-muted" />
                    </a>
                @else
                    <details class="group border-b border-line" @if ($item['active']) open @endif>
                        <summary
                            @class([
                                'flex min-h-13 cursor-pointer list-none items-center justify-between px-1 text-base font-extrabold [&::-webkit-details-marker]:hidden',
                                'text-primary' => $item['active'],
                            ])
                        >
                            {{ __($item['label']) }}
                            <flux:icon.chevron-down class="size-4.5 text-muted group-open:rotate-180" />
                        </summary>

                        <ul @class(['pb-3 pt-1', 'grid grid-cols-2 gap-0.5' => $item['type'] === 'mega'])>
                            @foreach ($item['menu']['items'] as $entry)
                                <li><x-layouts::public.menu-item :item="$entry" :compact="$item['type'] === 'mega'" /></li>
                            @endforeach
                        </ul>

                        @if ($item['type'] === 'menu' && $item['menu']['cta'])
                            <div class="mb-3 flex items-center justify-between gap-3 rounded-2xl bg-primary-soft px-4 py-3 text-sm font-bold">
                                <span>{{ __($item['menu']['cta']['text']) }}</span>
                                <flux:button :href="$item['menu']['cta']['url']" variant="primary" size="sm">{{ __($item['menu']['cta']['label']) }}</flux:button>
                            </div>
                        @endif
                    </details>
                @endif
            @endforeach
        </nav>

        <div class="grid gap-2 border-t border-line bg-surface p-4 pb-safe">
            <x-layouts::public.auth :auth="$auth" :block="true" />
        </div>
    </div>
</dialog>