@php($fontUrl = app(\App\Support\SiteHead::class)->fontUrl())

@if ($fontUrl)
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="{{ $fontUrl }}" rel="stylesheet">
@endif
