@props(['icon' => null])

@php
    $iconName = $icon ?? setting('site.logo_icon', 'store');

    if ($iconName === 'sparkle') {
        // Keep installations on the previous seeded default aligned with the marketplace mark.
        $iconName = 'store';
    }

    $supportedIcons = ['store', 'globe', 'shopping-bag', 'package'];

    if (! is_string($iconName) || ! in_array($iconName, $supportedIcons, true)) {
        throw new InvalidArgumentException('Unsupported site logo icon.');
    }
@endphp

<x-dynamic-component
    :component="'lucide-'.$iconName"
    {{ $attributes->merge(['stroke-width' => '2.2', 'aria-hidden' => 'true']) }}
/>
