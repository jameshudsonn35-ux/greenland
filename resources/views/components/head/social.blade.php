@props(['title' => null, 'description' => null, 'image' => null])
@php
    $head = app(\App\Support\SiteHead::class);
    $socialImage = $head->assetUrl($image) ?: $head->asset('site.og_default_image');
    $socialTitle = $head->fullTitle($title);
    $socialDescription = $head->description($description);
    $twitterHandle = $head->twitterHandle();
@endphp

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $head->siteName() }}">
<meta property="og:title" content="{{ $socialTitle }}">
<meta property="og:description" content="{{ $socialDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
@if ($socialImage)
    <meta property="og:image" content="{{ $socialImage }}">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="twitter:card" content="summary">
@endif
<meta name="twitter:title" content="{{ $socialTitle }}">
<meta name="twitter:description" content="{{ $socialDescription }}">
@if ($twitterHandle !== '')
    <meta name="twitter:site" content="{{ $twitterHandle }}">
@endif
@if ($socialImage)
    <meta name="twitter:image" content="{{ $socialImage }}">
@endif