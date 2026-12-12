@props(['title' => null])

@php($layout = auth()->check() ? config('marketplace.layouts.member') : config('marketplace.layouts.guest'))

<x-dynamic-component :component="$layout" :title="$title ?? __('Marketplace')">
    <div class="space-y-8">
        {{ $slot }}
    </div>
</x-dynamic-component>