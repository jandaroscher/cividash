{{--
SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
--}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
@if($url['lastmod'])
        <lastmod>{{ $url['lastmod'] }}</lastmod>
@endif
@foreach($url['alternates'] as $lang => $href)
        <xhtml:link rel="alternate" hreflang="{{ $lang }}" href="{{ $href }}"/>
@endforeach
    </url>
@endforeach
</urlset>
