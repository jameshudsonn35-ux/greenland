<x-dynamic-component
    :component="auth()->check() ? config('marketplace.layouts.member') : config('marketplace.layouts.guest')"
    :title="__('Domains')"
>
    @include('domains.search-panel', [
        'q' => $q,
        'ready' => $ready,
        'popular' => $popular,
    ])
</x-dynamic-component>
