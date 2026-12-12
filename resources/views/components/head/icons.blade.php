@php
    $head = app(\App\Support\SiteHead::class);
    $favicon = $head->asset('site.favicon');
    $faviconPath = $favicon ? parse_url($favicon, PHP_URL_PATH) : null;
    $faviconExtension = is_string($faviconPath) ? strtolower(pathinfo($faviconPath, PATHINFO_EXTENSION)) : '';
    $faviconMime = [
        'ico' => 'image/x-icon',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ][$faviconExtension] ?? null;
    $touchIcon = $head->asset('site.apple_touch_icon') ?: $favicon ?: '/apple-touch-icon.png';
@endphp

@if ($favicon)
    <link rel="icon" @if ($faviconMime) type="{{ $faviconMime }}" @endif href="{{ $favicon }}">
    @if ($faviconExtension === 'svg')
        <link rel="mask-icon" href="{{ $favicon }}" color="{{ $head->primary() }}">
    @endif
@else
    <link rel="icon" href="/favicon.ico" sizes="any">
@endif

<link rel="apple-touch-icon" href="{{ $touchIcon }}">