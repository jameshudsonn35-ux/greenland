@props([
    'title',
    'accent' => null,
    'description' => null,
    'eyebrow' => null,
])

<div class="space-y-3">
    @if ($eyebrow)
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-primary-ink">{{ $eyebrow }}</p>
    @endif

    <h1 class="text-balance text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">
        {{ $title }}
        @if ($accent)
            <span class="text-primary">{{ $accent }}</span>
        @endif
    </h1>

    @if ($description)
        <p class="text-sm leading-relaxed text-muted">{{ $description }}</p>
    @endif
</div>