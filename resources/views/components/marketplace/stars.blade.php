@props(['rating' => 0, 'size' => 'size-3.5'])

@php($filled = (int) round((float) $rating))

<span class="inline-flex items-center gap-0.5" role="img" aria-label="{{ __(':rating out of 5', ['rating' => number_format((float) $rating, 1)]) }}">
    @for ($i = 1; $i <= 5; $i++)
        <flux:icon.star variant="solid" class="{{ $size }} {{ $i <= $filled ? 'text-warning' : 'text-line' }}" />
    @endfor
</span>