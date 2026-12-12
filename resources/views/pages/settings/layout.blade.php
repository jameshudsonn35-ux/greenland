<div class="w-full">
    <nav aria-label="{{ __('Settings sections') }}" class="grid w-full grid-cols-3 gap-1 rounded-xl border border-line bg-surface-2/70 p-1 sm:inline-grid sm:w-fit">
        <a
            href="{{ route('profile.edit') }}"
            wire:navigate
            @class([
                'flex min-h-10 items-center justify-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-semibold transition sm:min-h-11 sm:gap-2 sm:px-3',
                'bg-surface text-primary shadow-soft ring-1 ring-line' => request()->routeIs('profile.edit'),
                'text-muted hover:bg-surface/70 hover:text-txt' => ! request()->routeIs('profile.edit'),
            ])
            @if (request()->routeIs('profile.edit')) aria-current="page" @endif
        >
            <flux:icon.user-circle class="size-4 shrink-0" />
            <span>{{ __('Profile') }}</span>
        </a>
        <a
            href="{{ route('security.edit') }}"
            wire:navigate
            @class([
                'flex min-h-10 items-center justify-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-semibold transition sm:min-h-11 sm:gap-2 sm:px-3',
                'bg-surface text-primary shadow-soft ring-1 ring-line' => request()->routeIs('security.edit'),
                'text-muted hover:bg-surface/70 hover:text-txt' => ! request()->routeIs('security.edit'),
            ])
            @if (request()->routeIs('security.edit')) aria-current="page" @endif
        >
            <flux:icon.shield-check class="size-4 shrink-0" />
            <span>{{ __('Security') }}</span>
        </a>
        <a
            href="{{ route('appearance.edit') }}"
            wire:navigate
            @class([
                'flex min-h-10 items-center justify-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-semibold transition sm:min-h-11 sm:gap-2 sm:px-3',
                'bg-surface text-primary shadow-soft ring-1 ring-line' => request()->routeIs('appearance.edit'),
                'text-muted hover:bg-surface/70 hover:text-txt' => ! request()->routeIs('appearance.edit'),
            ])
            @if (request()->routeIs('appearance.edit')) aria-current="page" @endif
        >
            <flux:icon.sun class="size-4 shrink-0" />
            <span>{{ __('Appearance') }}</span>
        </a>
    </nav>

    <header class="mt-7 border-b border-line pb-5 sm:mt-8 sm:pb-6">
        <h2 class="text-2xl font-extrabold tracking-tight text-txt sm:text-3xl">{{ $heading ?? '' }}</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">{{ $subheading ?? '' }}</p>
    </header>

    <div class="mt-6 w-full">
        {{ $slot }}
    </div>
</div>
