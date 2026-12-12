@props([
    'size' => 'md',
    'href' => null,
    'name' => null,
    'shadow' => null,
    'textSize' => null,
    'icon' => null,
    'gradient' => null,
    'withName' => false,
    'sidebar' => false,
])

@php
    use App\Support\SiteHead;

    $head = app(SiteHead::class);
    $displayName = $name ?? $head->siteName();
    $icon ??= setting('site.logo_icon', 'store');

    $presets = [
        'sm' => [
            'tile' => 'size-7 rounded-lg',
            'text' => 'text-xs',
            'shadow' => 'shadow-sm',
            'logo' => 'h-7 max-w-[140px]',
        ],
        'md' => [
            'tile' => 'size-9 rounded-xl',
            'text' => 'text-[15px]',
            'shadow' => 'shadow-sm',
            'logo' => 'h-9 max-w-[180px]',
        ],
        'lg' => [
            'tile' => 'size-11 rounded-2xl',
            'text' => 'text-2xl',
            'shadow' => 'shadow-lg',
            'logo' => 'h-11 max-w-[220px]',
        ],
    ];

    $preset = $presets[$size] ?? $presets['md'];
    $shadowClass = match (true) {
        $shadow === true => 'shadow-lg',
        $shadow === false => '',
        default => $preset['shadow'],
    };
    $textClass = match (true) {
        $textSize === 'inherit' => '',
        $textSize === null => $preset['text'],
        default => $textSize,
    };

    $logoLight = $head->asset('site.logo_light');
    $logoDark = $head->asset('site.logo_dark');

    if (! $logoLight && $logoDark) {
        $logoLight = $logoDark;
    }

    if (! $logoDark && $logoLight) {
        $logoDark = $logoLight;
    }

    $hasLogo = $logoLight !== null;
    $tileClass = trim("{$preset['tile']} grid shrink-0 place-items-center text-white {$shadowClass}");
    $extraClass = $attributes->get('class');
    $wrapperClass = trim("flex items-center gap-2.5 {$extraClass}");
    $logoClass = trim("{$preset['logo']} w-auto shrink-0 object-contain {$shadowClass}");
    $background = $gradient ?? 'linear-gradient(135deg, #16A36A 0%, #0E7A4E 60%, #0B5E3C 100%)';
@endphp

@if ($sidebar)
    <flux:sidebar.brand :name="$displayName" :href="$href" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
            <x-app-logo-icon :icon="$icon" class="size-5 fill-current text-white dark:text-black" />
        </x-slot>
    </flux:sidebar.brand>
@else
    @if ($href)
        <a
            href="{{ $href }}"
            wire:navigate
            {{ $attributes->except(['class', 'wire:navigate'])->merge(['class' => $wrapperClass]) }}
        >
    @else
        <div {{ $attributes->except('class')->merge(['class' => $wrapperClass]) }}>
    @endif

        @if ($hasLogo)
            <img
                src="{{ $logoLight }}"
                alt="{{ $displayName }}"
                class="{{ $logoClass }} sidebar-brand-image dark:hidden"
                loading="eager"
                decoding="async"
                draggable="false"
            >
            <img
                src="{{ $logoDark }}"
                alt="{{ $displayName }}"
                class="{{ $logoClass }} sidebar-brand-image hidden dark:block"
                loading="eager"
                decoding="async"
                draggable="false"
            >

            @if ($withName)
                <span class="sidebar-brand-label font-extrabold tracking-tight {{ $textClass }}">
                    {{ $displayName }}
                </span>
            @endif
        @else
            <span class="{{ $tileClass }} sidebar-brand-mark" style="background: {{ $background }}">
                <x-app-logo-icon :icon="$icon" class="size-4 text-white" />
            </span>
            <span class="sidebar-brand-label font-extrabold tracking-tight {{ $textClass }}">
                {{ $displayName }}
            </span>
        @endif

    @if ($href)
        </a>
    @else
        </div>
    @endif
@endif
