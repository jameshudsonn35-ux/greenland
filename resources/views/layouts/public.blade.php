<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', [
            'title' => $title ?? null,
            'description' => $description ?? null,
            'robots' => $robots ?? null,
            'image' => $image ?? null,
            'canonical' => $canonical ?? null,
        ])
    </head>
    <body class="min-h-dvh bg-background font-sans text-txt antialiased">
        <x-ui.preloader />
        <x-public-header :current="$current ?? null" />

        <main id="main" class="mx-auto w-full max-w-content px-3 py-6 sm:px-5 lg:px-7">
            {{ $slot }}
        </main>

        <x-public-footer />
       <x-cookie-consent />

        @stack('scripts')
        @fluxScripts
        @livewireScripts
    </body>
</html>