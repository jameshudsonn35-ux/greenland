@props(['asset', 'size' => 'md'])

@php
    $display = $asset?->display ?? [];
    $sizeClasses = match ($size) {
        'xs' => 'size-6 text-xs',
        'sm' => 'size-8 text-sm',
        'lg' => 'size-12 text-lg',
        default => 'size-10 text-base',
    };
    $glyph = $display['glyph'] ?? null;
    $glyph = $glyph ?: match (strtoupper((string) $asset?->symbol)) {
        'BTC' => '₿',
        'ETH' => 'Ξ',
        'USDT' => '₮',
        'USDC' => '$',
        default => strtoupper(mb_substr((string) $asset?->symbol, 0, 1)),
    };
@endphp

<span {{ $attributes->class(['inline-grid shrink-0 place-items-center overflow-hidden rounded-full font-extrabold text-white', $sizeClasses]) }}
      style="background-color: {{ $display['color'] ?? '#64748b' }}"
      aria-hidden="true">
    @if (($display['type'] ?? null) === 'image' && filled($display['url'] ?? null))
        <img src="{{ $display['url'] }}" alt="" class="size-full object-contain">
    @else
        {{ $glyph }}
    @endif
</span>
