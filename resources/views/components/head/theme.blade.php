@php($head = app(\App\Support\SiteHead::class))

<style @if ($nonce = $head->nonce()) nonce="{{ $nonce }}" @endif>
    {!! \App\Support\ThemeCss::render() !!}

    :root {
        --font-sans: {!! $head->fontStack() !!};
    }

    html {
        text-size-adjust: 100%;
    }

    a, button, label, select, summary, [role="button"], input, textarea {
        touch-action: manipulation;
    }

    @media (pointer: coarse) {
        input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"]):not([type="submit"]):not([type="button"]),
        select,
        textarea,
        [data-flux-control] {
            font-size: 16px !important;
        }
    }
</style>