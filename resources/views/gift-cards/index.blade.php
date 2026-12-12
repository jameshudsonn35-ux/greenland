@php
    $layout = auth()->check() ? config('marketplace.layouts.member') : config('p2p.layout');
@endphp

<x-dynamic-component :component="$layout" :title="__('Gift cards')">
    <livewire:gift-cards.marketplace />
</x-dynamic-component>
