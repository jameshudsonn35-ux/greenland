@props(['title' => null, 'description' => null, 'robots' => null, 'canonical' => null])
@php($head = app(\App\Support\SiteHead::class))

<title>{{ $head->fullTitle($title) }}</title>
<meta name="description" content="{{ $head->description($description) }}">
<meta name="robots" content="{{ $head->robots($robots) }}">
<link rel="canonical" href="{{ $canonical ?? url()->current() }}">

<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="{{ $head->primary() }}" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="{{ $head->chromeDark() }}" media="(prefers-color-scheme: dark)">
<meta name="application-name" content="{{ $head->siteName() }}">
<meta name="apple-mobile-web-app-title" content="{{ $head->siteName() }}">

@if ($verificationToken = $head->verificationToken())
    <meta name="google-site-verification" content="{{ $verificationToken }}">
@endif