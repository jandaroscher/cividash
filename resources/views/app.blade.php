{{--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
--}}

@php
    $generalSettings = app(\App\Settings\GeneralSettings::class);
    $faviconUrl = app(\App\Services\Media\MediaLibrary::class)->url($generalSettings->favicon);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta->title ?? config('app.name', 'Laravel') }}</title>
    @if($noindex ?? false)
    <meta name="robots" content="noindex">
    @endif

    @if(isset($meta))
    <meta name="description" content="{{ $meta->description }}">
    <link rel="canonical" href="{{ $meta->canonicalUrl }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="{{ $meta->ogType }}">
    <meta property="og:title" content="{{ $meta->title }}">
    <meta property="og:description" content="{{ $meta->description }}">
    <meta property="og:url" content="{{ $meta->canonicalUrl }}">
    @if($meta->siteName)
    <meta property="og:site_name" content="{{ $meta->siteName }}">
    @endif
    @if($meta->image)
    <meta property="og:image" content="{{ $meta->image }}">
    @if($meta->imageWidth && $meta->imageHeight)
    <meta property="og:image:width" content="{{ $meta->imageWidth }}">
    <meta property="og:image:height" content="{{ $meta->imageHeight }}">
    @endif
    @if($meta->imageAlt)
    <meta property="og:image:alt" content="{{ $meta->imageAlt }}">
    @endif
    @endif
    <meta property="og:locale" content="{{ $meta->locale === 'en' ? 'en_US' : 'de_DE' }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $meta->title }}">
    <meta name="twitter:description" content="{{ $meta->description }}">
    @if($meta->image)
    <meta name="twitter:image" content="{{ $meta->image }}">
    @if($meta->imageAlt)
    <meta name="twitter:image:alt" content="{{ $meta->imageAlt }}">
    @endif
    @endif

    {{-- Hreflang --}}
    @foreach($meta->hreflangLinks as $hreflang)
    <link rel="alternate" hreflang="{{ $hreflang['lang'] }}" href="{{ $hreflang['url'] }}">
    @endforeach

    @if($meta->jsonLd)
    {{-- JSON_HEX_TAG keeps editor text from closing the script element. --}}
    <script type="application/ld+json">{!! json_encode($meta->jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    @endif

    @if($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}">
    @endif

    <script>window.__TENANT__ = @json($tenant);</script>
    @if($tracking ?? null)
    <script>window.__TRACKING__ = @json($tracking);</script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if($ssr ?? null)
    {{-- Theme variables and fonts up front, so server-rendered content does not restyle on load. "<" cannot end the style element. --}}
    <style>{!! str_replace('<', '\\3c ', $ssr['themeCss']) !!}</style>
    @endif
</head>
<body>
    <div id="app">{!! $ssr['html'] ?? '' !!}</div>
    {{-- Teleport target: server-rendered pages cannot hydrate teleports into body. --}}
    <div id="teleports">{!! $ssr['teleports'] ?? '' !!}</div>
    @if($ssr ?? null)
    <script>window.__CIVIDASH_SSR_STATE__ = @json($ssr['state']);</script>
    @endif
</body>
</html>
