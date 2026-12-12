@props(['title', 'subtitle' => null, 'href' => null, 'link' => null, 'id' => null])

<div {{ $attributes->class('mb-4 flex items-end justify-between gap-3') }}>
    <div class="min-w-0">
        <h2 @if ($id) id="{{ $id }}" @endif class="text-base font-extrabold tracking-tight text-txt sm:text-lg">{{ $title }}</h2>

        @if ($subtitle)
            <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($href && $href !== '#' && $link)
        <a href="{{ $href }}" wire:navigate
           class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-1.5 text-xs font-bold text-primary-ink transition hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
            {{ $link }}
            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
        </a>
    @endif
</div>