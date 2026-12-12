@props([
    'code' => '404',
    'eyebrow' => __('Request unavailable'),
    'title' => __('We could not complete that request.'),
    'description' => __('Try again or return to the site to continue.'),
])

@php
    $siteName = trim((string) setting('site.name', config('app.name', 'Greenland')));
    $siteName = $siteName !== '' ? $siteName : (string) config('app.name', 'Greenland');
@endphp

<x-layouts::public :title="$title" :description="$description">
    <section class="relative isolate flex min-h-[65vh] items-center py-8 sm:py-12" aria-labelledby="error-title">
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="absolute -left-20 top-8 size-56 rounded-full bg-primary/10 blur-3xl sm:size-72"></div>
            <div class="absolute -right-20 bottom-0 size-64 rounded-full bg-primary/10 blur-3xl sm:size-80"></div>
        </div>

        <div class="grid w-full overflow-hidden rounded-3xl border border-line bg-surface shadow-soft lg:grid-cols-2">
            <div class="relative flex min-h-72 items-center justify-center overflow-hidden bg-green-950 px-6 py-12 text-white sm:min-h-96 lg:min-h-[32rem]">
                <div class="pointer-events-none absolute inset-0 opacity-15" aria-hidden="true">
                    <div class="absolute -right-40 -top-40 size-[30rem] rounded-full border border-white/70 sm:size-[38rem]"></div>
                    <div class="absolute -right-24 -top-24 size-[22rem] rounded-full border border-white/70 sm:size-[30rem]"></div>
                    <div class="absolute -right-8 -top-8 size-[14rem] rounded-full border border-white/70 sm:size-[22rem]"></div>
                </div>

                <div class="pointer-events-none absolute inset-0 opacity-10 [background-image:radial-gradient(white_1px,transparent_1px)] [background-size:22px_22px]" aria-hidden="true"></div>

                <div class="relative flex flex-col items-center text-center">
                    <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[0.65rem] font-extrabold uppercase tracking-[0.2em] text-white/80">{{ $siteName }} {{ __('Support') }}</span>
                    <span class="error-code-type mt-7 text-white drop-shadow-lg">{{ $code }}</span>
                    <span class="mt-7 h-1 w-12 rounded-full bg-primary" aria-hidden="true"></span>
                    <span class="mt-4 text-xs font-bold uppercase tracking-[0.18em] text-white/75">{{ $eyebrow }}</span>
                </div>
            </div>

            <div class="flex flex-col justify-center px-6 py-10 sm:px-10 sm:py-12 lg:px-14">
                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-primary/20 bg-primary/5 px-3 py-1.5 text-xs font-bold text-primary">
                    <span class="size-1.5 rounded-full bg-primary" aria-hidden="true"></span>
                    {{ $eyebrow }}
                </span>

                <p class="mt-6 font-mono text-xs font-bold uppercase tracking-[0.18em] text-muted">{{ __('Error :code', ['code' => $code]) }}</p>
                <h1 id="error-title" class="mt-3 max-w-xl text-balance text-3xl font-extrabold leading-tight tracking-tight text-txt sm:text-4xl lg:text-5xl">
                    {{ $title }}
                </h1>
                <p class="mt-4 max-w-lg text-sm leading-relaxed text-muted sm:text-base">
                    {{ $description }}
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('home') }}" wire:navigate class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-primary-foreground transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2 focus-visible:ring-offset-surface">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true">
                            <path d="m10 17-5-5 5-5M5 12h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        {{ __('Back to :site', ['site' => $siteName]) }}
                    </a>
                    <a href="{{ route('help.index') }}" wire:navigate class="inline-flex min-h-12 items-center justify-center rounded-xl border border-line bg-surface px-5 py-3 text-sm font-bold text-txt transition hover:border-primary/40 hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                        {{ __('Visit the help center') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts::public>
