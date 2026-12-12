@props(['model', 'size' => 'size-9'])

@php
    $type = $model->media_type instanceof \BackedEnum ? $model->media_type->value : (string) $model->media_type;
    $platformCode = isset($model->code) ? (string) $model->code : null;
    $url = \App\Support\Boost\PlatformMedia::platformImageUrl($platformCode)
        ?? ($type === 'image' ? \App\Support\Boost\PlatformMedia::url($model->image) : null);
    $shortName = \App\Support\Boost\PlatformMedia::shortName($platformCode, (string) $model->name);
    $color = \App\Support\Boost\PlatformMedia::hex($model->color) ?? 'var(--primary)';
@endphp

@if ($url)
    <img src="{{ $url }}" alt="{{ $model->image_alt ?: $model->name }}" loading="lazy" decoding="async" {{ $attributes->class([$size, 'shrink-0 rounded-xl object-contain']) }}>
@else
    <span {{ $attributes->class([$size, 'grid shrink-0 place-items-center rounded-xl text-xs font-extrabold text-white']) }} style="background-color: {{ $color }}" aria-label="{{ $model->name }}">
        {{ $shortName }}
    </span>
@endif