<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="bg-background text-txt antialiased">

        {{-- Phone/tablet: stacked (banner, then form sheet).
             Desktop: exactly one screen tall; the panel is fixed, only the form side scrolls. --}}
        <div class="flex min-h-dvh flex-col lg:grid lg:h-dvh lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:grid-rows-[minmax(0,1fr)] lg:py-4 lg:ps-4">

            {{-- Desktop brand panel --}}
            <x-auth.panel class="lg:h-full" />

            {{-- Phone/tablet banner --}}
            <header class="relative overflow-hidden px-6 pb-16 pt-6 text-white sm:px-10 lg:hidden">
                <x-auth.backdrop />

                <div class="relative flex items-center justify-between">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-base font-semibold" wire:navigate>
                        <span class="grid size-9 place-items-center rounded-xl bg-white/10 ring-1 ring-white/25 backdrop-blur">
                            <x-app-logo-icon class="h-5 fill-current text-white" />
                        </span>
                        {{ setting('site.name', config('app.name')) }}
                    </a>

                    <x-ui.theme-toggle class="bg-white/10 text-white ring-1 ring-white/20 backdrop-blur" />
                </div>

                <div class="relative mt-7 max-w-md space-y-2">
                    <h2 class="text-balance text-xl font-extrabold leading-tight tracking-tight">
                        {{ __(config('greenland.auth_panel.headline')) }}
                    </h2>
                    <p class="line-clamp-2 text-sm leading-relaxed text-white/70">
                        {{ __(config('greenland.auth_panel.description')) }}
                    </p>
                </div>
            </header>

            {{-- Form side: on phones it's a rounded sheet overlapping the banner --}}
            <main class="relative -mt-8 flex flex-1 flex-col rounded-t-[2rem] bg-background px-6 pb-6 pt-8 sm:px-10 lg:mt-0 lg:min-h-0 lg:overflow-y-auto lg:rounded-none lg:px-12 lg:pb-6 lg:pt-2 xl:px-16">

                <div class="hidden items-center justify-between lg:flex">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-txt" wire:navigate>
                        <flux:icon.arrow-left class="size-4" />
                        {{ __('Back to site') }}
                    </a>

                    <x-ui.theme-toggle class="text-muted hover:bg-surface-2 hover:text-txt" />
                </div>

                {{-- my-auto centres when there is room and never clips the top when there isn't --}}
                <div class="mx-auto my-auto w-full max-w-md py-8 lg:py-10">
                    {{ $slot }}
                </div>

                <p class="text-center text-xs text-muted">
                    &copy; {{ date('Y') }} {{ setting('site.name', config('app.name')) }}
                </p>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-cookie-consent />

        @stack('scripts')
        @fluxScripts
    </body>
</html>