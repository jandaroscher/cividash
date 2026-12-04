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

        $meta = $metaTagService->resolve($request->path(), $request->getHost());
        $tenant = $request->attributes->get('resolved_tenant');

        return view('app', [
            'meta' => $meta,
            'tenant' => $tenant
                ? ['slug' => $tenant->slug, 'name' => $tenant->name, 'theme_slug' => $tenant->theme?->slug]
                : ['slug' => 'default', 'name' => null, 'theme_slug' => null],
            'tracking' => app(TrackingSettings::class)->frontendConfig(),
        ]);
    }
}
