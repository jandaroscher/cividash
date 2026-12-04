{{--
SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
--}}
{{-- Shown instead of the app while the dashboard is switched off in the site settings. --}}
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $siteName }}</title>
    @if($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, sans-serif; color: #1f2937; background: #fff; text-align: center; }
        main { padding: 2rem 1rem; max-width: 40rem; }
        img { max-width: 16rem; max-height: 6rem; height: auto; }
        h1 { font-size: 1.5rem; margin: 1.5rem 0 1rem; }
        p { margin: 0.25rem 0; }
    </style>
</head>
<body>
    <main>
        @if($logoUrl)
        {{-- Decorative: the site name follows as the heading. --}}
        <img src="{{ $logoUrl }}" alt="">
        @endif
        <h1>{{ $siteName }}</h1>
        <p>Die Seite ist gerade nicht erreichbar.</p>
        <p lang="en">The page is currently not available.</p>
    </main>
</body>
</html>
