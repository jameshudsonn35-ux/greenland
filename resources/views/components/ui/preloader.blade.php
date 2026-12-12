@props([
    'duration' => 1800,
    'tagline' => null,
])

@php
    $appName = trim((string) (
        setting('site_title')
        ?: setting('site_name')
        ?: config('app.name', 'Greenland')
    )) ?: 'Greenland';

    $initial = mb_strtoupper(mb_substr($appName, 0, 1)) ?: 'G';
    $taglineText = $tagline ?? (string) setting('splash_tagline', __('Your marketplace, ready when you are'));
    $durationMs = max(0, (int) $duration);
@endphp

<div
    x-data="{ show: true }"
    x-init="
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        window.setTimeout(() => {
            show = false;
            document.body.style.overflow = previousOverflow;
        }, {{ $durationMs }});
    "
    x-show="show"
    x-cloak
    x-transition:leave="transition ease-in duration-500"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[9999] flex min-h-dvh flex-col items-center justify-center overflow-hidden bg-[linear-gradient(135deg,#0f3d2c_0%,#172b24_55%,#0b241c_100%)] px-6 text-center text-white will-change-[opacity]"
    data-preloader-splash
    role="status"
    aria-live="polite"
    aria-label="{{ __('Loading :app', ['app' => $appName]) }}"
>
    <div class="pointer-events-none absolute -right-40 -top-48 size-[31rem] rounded-full bg-[radial-gradient(circle,rgba(22,163,106,0.42),transparent_65%)]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-48 -left-32 size-96 rounded-full bg-[radial-gradient(circle,rgba(213,182,106,0.15),transparent_68%)]" aria-hidden="true"></div>

    <div class="relative z-10 grid size-[5.25rem] place-items-center rounded-[1.375rem] bg-gradient-to-br from-[#16a36a] via-[#0e7a4e] to-[#0b5e3c] pb-1 font-serif text-[2.875rem] font-normal leading-none text-white shadow-[0_30px_60px_-20px_rgba(22,163,106,0.55)] ring-1 ring-inset ring-white/10 animate-[vd-mark-in_700ms_cubic-bezier(0.22,0.61,0.36,1)_both] motion-reduce:animate-none motion-reduce:transform-none" data-preloader-motion="mark" aria-hidden="true">
        {{ $initial }}
    </div>

    <h1 class="relative z-10 mt-7 pl-[0.24em] text-center text-[1.375rem] font-extrabold uppercase tracking-[0.24em] text-white animate-[vd-name-in_600ms_cubic-bezier(0.22,0.61,0.36,1)_350ms_both] motion-reduce:animate-none motion-reduce:tracking-[0.24em] motion-reduce:transform-none" data-preloader-motion="name">
        {{ $appName }}
    </h1>
    <p class="relative z-10 mt-2.5 max-w-xs px-6 text-center text-[0.78125rem] font-medium tracking-[0.04em] text-white/50 animate-[vd-tagline-in_500ms_cubic-bezier(0.22,0.61,0.36,1)_550ms_both] motion-reduce:animate-none motion-reduce:transform-none" data-preloader-motion="tagline">
        {{ $taglineText }}
    </p>

    <div class="relative z-10 mt-11 flex gap-[7px] animate-[vd-fade-in_400ms_ease_700ms_both] motion-reduce:animate-none" data-preloader-motion="dots" aria-hidden="true">
        <i class="size-[7px] rounded-full bg-white/25 animate-[vd-dot-pulse_1.2s_ease-in-out_infinite] motion-reduce:animate-none motion-reduce:bg-[#7fe0b4]" data-preloader-motion="dot"></i>
        <i class="size-[7px] rounded-full bg-white/25 animate-[vd-dot-pulse_1.2s_ease-in-out_150ms_infinite] motion-reduce:animate-none motion-reduce:bg-[#7fe0b4]" data-preloader-motion="dot"></i>
        <i class="size-[7px] rounded-full bg-white/25 animate-[vd-dot-pulse_1.2s_ease-in-out_300ms_infinite] motion-reduce:animate-none motion-reduce:bg-[#7fe0b4]" data-preloader-motion="dot"></i>
    </div>

    <p class="sr-only">{{ __('Getting your marketplace ready') }}</p>
</div>