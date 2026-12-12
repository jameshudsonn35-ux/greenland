@props([
    'name' => '',
    'src' => null,
    'initials' => null,
    'size' => 'md',
    'status' => null,
])

@php
    $initials = trim((string) ($initials ?: \Illuminate\Support\Str::initials((string) $name, true)));
    $initials = $initials !== '' ? mb_strtoupper(mb_substr($initials, 0, 2)) : '?';
    $sizes = [
        'sm' => 'size-8 text-[10px]',
        'md' => 'size-10 text-xs',
        'lg' => 'size-12 text-sm',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<span {{ $attributes->class([
    'relative inline-grid shrink-0 place-items-center rounded-full',
    $sizeClass,
]) }}>
    @if (is_string($src) && trim($src) !== '')
        <img
            src="{{ $src }}"
            alt="{{ $name !== '' ? $name : __('Profile') }}"
            class="absolute inset-0 size-full rounded-full object-cover"
        >
    @else
        <span class="grid size-full place-items-center rounded-full border border-primary/20 bg-primary/10 font-extrabold tracking-wide text-primary">
            {{ $initials }}
        </span>
    @endif

    @if ($status)
        <span @class([
            'absolute bottom-0 right-0 size-2.5 rounded-full border-2 border-surface',
            'bg-success' => $status === 'online',
            'bg-muted' => $status !== 'online',
        ]) aria-hidden="true"></span>
    @endif
</span>
