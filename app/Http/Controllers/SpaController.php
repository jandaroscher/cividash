<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Services\Media\MediaLibrary;
use App\Services\MetaTagService;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use App\Settings\TrackingSettings;
use Illuminate\Http\Request;

class SpaController extends Controller
{
    public function index(Request $request, MetaTagService $metaTagService)
    {
        $general = app(GeneralSettings::class);

        if (! $general->site_active) {
            $media = app(MediaLibrary::class);

            return response()->view('unavailable', [
                'siteName' => $general->site_name,
                'logoUrl' => $media->url(app(BrandingSettings::class)->logo_url),
                'faviconUrl' => $media->url($general->favicon),
            ], 503);
        }

        // Same redirect as the Vue router guard, so crawlers get a real one instead of duplicates.
        if (! $general->english_translation_active && preg_match('#^en(/|$)#', $request->path())) {
            $dePath = '/'.ltrim(substr($request->path(), 2), '/');
            $query = $request->getQueryString();

            return redirect($dePath.($query ? "?{$query}" : ''), 301);
        }

        // Decoded, because the frontend links tiles with encodeURIComponent and slugs are free text.
        $meta = $metaTagService->resolve($request->decodedPath(), $request->getHost());
        $tenant = $request->attributes->get('resolved_tenant');

        // Vue renders its own not-found page; the status keeps crawlers from indexing it.
        return response()->view('app', [
            'meta' => $meta,
            'noindex' => ! $general->search_indexing,
            'tenant' => $tenant
                ? ['slug' => $tenant->slug, 'name' => $tenant->name, 'theme_slug' => $tenant->theme?->slug]
                : ['slug' => 'default', 'name' => null, 'theme_slug' => null],
            'tracking' => app(TrackingSettings::class)->frontendConfig(),
        ], $meta->found ? 200 : 404);
    }
}
