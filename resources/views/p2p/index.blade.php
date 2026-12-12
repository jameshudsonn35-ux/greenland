@php($layout = auth()->check() ? config('marketplace.layouts.member') : config('p2p.layout'))

<x-dynamic-component :component="$layout" :title="__('P2P marketplace')">
    <div class="space-y-5">
        <livewire:p2p.offer-board />
    </div>
</x-dynamic-component>