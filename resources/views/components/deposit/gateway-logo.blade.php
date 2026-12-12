@props(['logo' => null, 'name' => '', 'size' => 'size-12'])

@if ($logo)
    <img src="{{ $logo }}" alt="{{ $name }}" loading="lazy" decoding="async"
        {{ $attributes->class([$size, 'shrink-0 rounded-xl bg-white object-contain p-1.5 ring-1 ring-line']) }}>
@else
    <span {{ $attributes->class([$size, 'grid shrink-0 place-items-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary ring-1 ring-line']) }} aria-hidden="true">
        {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
    </span>
@endif