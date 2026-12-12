@props([
    'title' => null,
    'description' => null,
    'robots' => null,
    'image' => null,
    'canonical' => null,
])

<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<x-head.meta :title="$title" :description="$description" :robots="$robots" :canonical="$canonical" />
<x-head.social :title="$title" :description="$description" :image="$image" />
<x-head.icons />
<x-head.fonts />

@livewireStyles
@vite(['resources/css/app.css', 'resources/js/app.js'])

<x-head.theme-init />
@php($head = app(\App\Support\SiteHead::class))
@fluxAppearance(['nonce' => $head->nonce()])

<x-head.theme />

@stack('head')