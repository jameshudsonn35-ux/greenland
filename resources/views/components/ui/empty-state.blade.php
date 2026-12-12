@props([
    'icon' => 'inbox',
    'title',
    'text' => null,
    'compact' => false,
])

@php
    $iconSize = $compact ? 'size-12' : 'size-14';
@endphp

<section
    {{ $attributes->class([
        'text-center',
        'rounded-3xl border border-dashed border-line bg-surface px-5 py-10 shadow-soft sm:px-8 sm:py-12' => ! $compact,
        'rounded-2xl border border-dashed border-line bg-surface/70 px-4 py-7' => $compact,
    ]) }}
    role="status"
>
    <div class="mx-auto flex max-w-md flex-col items-center">
        <span class="relative mb-4 grid {{ $iconSize }} place-items-center rounded-2xl bg-primary-soft text-primary ring-1 ring-primary/10" aria-hidden="true">
            <span class="absolute inset-1 rounded-xl bg-primary/5"></span>
            <x-dynamic-component :component="'lucide-'.$icon" class="relative size-6" />
        </span>
        <h3 class="text-base font-extrabold tracking-tight text-txt">{{ $title }}</h3>
        @if ($text)
            <p class="mt-1.5 max-w-sm text-sm leading-relaxed text-muted">{{ $text }}</p>
        @endif
        @isset($action)
            <div class="mt-5 flex flex-wrap justify-center gap-2.5">{{ $action }}</div>
        @endisset
    </div>
</section>
