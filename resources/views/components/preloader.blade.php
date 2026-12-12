@props([
    'duration' => 1800,
    'tagline' => null,
])

<x-ui.preloader :duration="$duration" :tagline="$tagline" />
