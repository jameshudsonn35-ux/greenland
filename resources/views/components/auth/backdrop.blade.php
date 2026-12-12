@php
    $image = config('greenland.auth_panel.image');
    $src = $image
        ? (str_starts_with($image, 'http') ? $image : asset(ltrim($image, '/')))
        : null;
@endphp

{{-- Decorative background. First child of a `relative overflow-hidden` parent.
     No negative z-index: later siblings simply paint on top of it. --}}
<div {{ $attributes->class('absolute inset-0 overflow-hidden') }} aria-hidden="true">

    @if ($src)
        {{-- Image + mandatory dark overlay: white text always stays readable --}}
        <img src="{{ $src }}" alt="" class="absolute inset-0 size-full object-cover" fetchpriority="high">
        <div class="absolute inset-0 bg-linear-to-b from-neutral-950/85 via-neutral-950/65 to-neutral-950/95"></div>
    @else
        {{-- Solid base (always visible), then a gradient derived from --primary --}}
        <div class="absolute inset-0 bg-green-950"></div>
        <div class="absolute inset-0"
             style="background-image: linear-gradient(160deg, color-mix(in srgb, var(--primary), black 50%) 0%, color-mix(in srgb, var(--primary), black 76%) 55%, color-mix(in srgb, var(--primary), black 88%) 100%);"></div>
        <div class="absolute -end-24 -top-32 size-[28rem] rounded-full blur-3xl"
             style="background-color: color-mix(in srgb, var(--primary) 30%, transparent);"></div>
        <div class="absolute -bottom-40 -start-32 size-[28rem] rounded-full blur-3xl"
             style="background-color: color-mix(in srgb, var(--info) 16%, transparent);"></div>
    @endif

    {{-- Contour lines --}}
    <svg class="absolute inset-0 size-full text-white" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice"
         fill="none" stroke="currentColor" stroke-opacity="0.07" stroke-width="1">
        <circle cx="520" cy="110" r="90" />
        <circle cx="520" cy="110" r="170" />
        <circle cx="520" cy="110" r="250" />
        <circle cx="520" cy="110" r="330" />
        <circle cx="520" cy="110" r="410" />
        <circle cx="40" cy="780" r="110" />
        <circle cx="40" cy="780" r="200" />
        <circle cx="40" cy="780" r="290" />
        <circle cx="40" cy="780" r="380" />
    </svg>
</div>