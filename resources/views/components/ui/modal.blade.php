@props([
    'name',
    'maxWidth' => 'md', // sm | md | lg | xl | 2xl
])

@php
    $widths = [
        'sm'  => 'max-w-sm',
        'md'  => 'max-w-lg',
        'lg'  => 'max-w-2xl',
        'xl'  => 'max-w-4xl',
        '2xl' => 'max-w-6xl',
    ];
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail.name === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail.name === '{{ $name }}') open = false"
    x-show="open"
    x-on:keydown.escape.window="open = false"
    x-cloak
    {{ $attributes->class(['fixed inset-0 z-[200] m-0 flex items-center justify-center overflow-y-auto p-4']) }}
    role="dialog"
    aria-modal="true"
>
    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/65 backdrop-blur-md" x-on:click="open = false"></div>

    {{-- Panel --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-premium duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 scale-[.97]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-premium duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-[.97]"
        class="relative flex max-h-[90vh] w-full flex-col overflow-hidden {{ $widths[$maxWidth] ?? 'max-w-lg' }} rounded-2xl border border-line bg-surface text-txt shadow-lift"
    >
        @if (isset($title) || isset($description))
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    @if (isset($title))
                        <h3 class="text-base font-extrabold tracking-tight text-txt">{{ $title }}</h3>
                    @endif
                    @if (isset($description))
                        <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $description }}</p>
                    @endif
                </div>
                <button type="button" x-on:click="open = false"
                    class="-m-1.5 shrink-0 rounded-lg p-2 text-muted transition-colors hover:bg-surface-2 hover:text-txt focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                    <x-lucide-x class="size-5" />
                </button>
            </div>
        @endif

        <div class="min-h-0 overflow-y-auto p-5 sm:p-6">
            {{ $slot }}
        </div>

        @if (isset($footer))
            <div class="flex shrink-0 items-center gap-2.5 border-t border-line bg-surface-2/60 px-5 py-4 sm:px-6">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>