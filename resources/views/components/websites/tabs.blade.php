@props(['active' => 'explore'])

<nav class="inline-flex w-fit gap-1 rounded-xl border border-line bg-surface-2 p-1" aria-label="{{ __('Website marketplace') }}">
    <a href="{{ route('websites.index') }}" wire:navigate @class([
        'rounded-lg px-3.5 py-2 text-xs font-extrabold transition',
        'tab-active' => $active === 'explore',
        'tab-idle' => $active !== 'explore',
    ]) @if ($active === 'explore') aria-current="page" @endif>
        {{ __('Ready-made websites') }}
    </a>
    <a href="{{ route('websites.projects') }}" wire:navigate @class([
        'rounded-lg px-3.5 py-2 text-xs font-extrabold transition',
        'tab-active' => $active === 'projects',
        'tab-idle' => $active !== 'projects',
    ]) @if ($active === 'projects') aria-current="page" @endif>
        {{ __('My projects') }}
    </a>
</nav>
