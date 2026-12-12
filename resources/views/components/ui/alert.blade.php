@props([
    'variant' => 'info',
    'banner' => false,
    'title' => null,
    'icon' => null,
    'dismissible' => false,
    'maxWidth' => 'max-w-[1500px]',
])

@php
    $variants = [
        'info' => [
            'box' => 'border-info/30 bg-gradient-to-r from-info/10 via-info/5 to-surface',
            'iconBox' => 'bg-info/10 ring-info/15',
            'icon' => 'text-info',
            'accent' => 'text-sky-700 dark:text-sky-400',
            'path' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
        ],
        'success' => [
            'box' => 'border-success/30 bg-gradient-to-r from-success/10 via-success/5 to-surface',
            'iconBox' => 'bg-success/10 ring-success/15',
            'icon' => 'text-success',
            'accent' => 'text-green-700 dark:text-green-400',
            'path' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
        ],
        'warning' => [
            'box' => 'border-warning/30 bg-gradient-to-r from-warning/15 via-warning/5 to-surface',
            'iconBox' => 'bg-warning/15 ring-warning/20',
            'icon' => 'text-warning',
            'accent' => 'text-amber-700 dark:text-amber-400',
            'path' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 1.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.008v.008H12v-.008Z',
        ],
        'danger' => [
            'box' => 'border-danger/30 bg-gradient-to-br from-danger/10 via-surface to-surface',
            'iconBox' => 'bg-danger/10 ring-danger/15',
            'icon' => 'text-danger',
            'accent' => 'text-red-700 dark:text-red-400',
            'path' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
        ],
        'brand' => [
            'box' => 'border-primary/25 bg-gradient-to-r from-primary-soft via-primary-soft/50 to-surface',
            'iconBox' => 'bg-primary/10 ring-primary/15',
            'icon' => 'text-primary',
            'accent' => 'text-primary-hover dark:text-primary',
            'path' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        ],
    ];
    $variantData = $variants[$variant] ?? $variants['info'];
    $role = in_array($variant, ['warning', 'danger'], true) ? 'alert' : 'status';
@endphp

<div
    {{ $attributes->merge(['role' => $role])->class([
        'text-txt',
        $variantData['box'],
        'border-b px-4 py-3 sm:px-5 lg:px-7' => $banner,
        'rounded-2xl border px-4 py-3.5 sm:px-5' => ! $banner,
    ]) }}
    @if ($dismissible) x-data="{ open: true }" x-show="open" x-transition.opacity x-cloak @endif
>
    <div @class(['flex flex-wrap items-center gap-x-4 gap-y-2', 'mx-auto w-full '.$maxWidth => $banner])>
        <div class="flex min-w-0 flex-[1_1_16rem] items-start gap-3">
            @if ($icon !== false)
                <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl ring-1 {{ $variantData['iconBox'] }} {{ $variantData['icon'] }}">
                    @if ($icon)
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-[18px]" aria-hidden="true" />
                    @else
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $variantData['path'] }}" />
                        </svg>
                    @endif
                </span>
            @endif

            <div class="min-w-0 text-sm leading-snug">
                @if ($title)
                    <p class="font-extrabold">{{ $title }}</p>
                @endif
                <div @class(['font-semibold' => ! $title, 'mt-0.5 text-muted' => $title])>{{ $slot }}</div>
            </div>
        </div>

        @isset($actions)
            <div @class([
                'shrink-0 text-sm font-extrabold sm:pl-0 '.$variantData['accent'].' [&_a]:underline-offset-2 [&_a:hover]:underline [&_button]:font-extrabold [&_button:hover]:underline',
                'pl-[48px]' => $icon !== false,
            ])>
                {{ $actions }}
            </div>
        @endisset

        @if ($dismissible)
            <button type="button" x-on:click="open = false" aria-label="{{ __('Dismiss') }}" class="-my-1 -mr-1 grid size-8 shrink-0 place-items-center rounded-lg text-muted transition hover:bg-txt/5 hover:text-txt">
                <x-lucide-x class="size-4" aria-hidden="true" />
            </button>
        @endif
    </div>
</div>
