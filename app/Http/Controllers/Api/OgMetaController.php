<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MetaTagService;
use App\Settings\GeneralSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OgMetaController extends Controller
{
    /**
     * Retrieve the head and status data of a public page.
     *
     * Returns what the HTML shell of the SPA renders for a path: title, description,
     * Open Graph and hreflang data, structured data, whether the path exists, whether
     * search engines may index the dashboard, and the German path an English URL
     * redirects to while English is switched off. A frontend served by another server
     * can build the same head and status code from it.
     *
     * @group Public API - Configuration
     *
     * @unauthenticated
     *
     * @queryParam path string required Path of the public page, with or without query string. Example: /tiles/energy
     *
     * @response 200 scenario="Tile page" {"title": "Energy | Demo City", "description": "Energy use of municipal buildings.", "image": null, "image_alt": null, "image_width": null, "image_height": null, "canonical_url": "https://demo-city.example.org/tiles/energy", "og_type": "website", "locale": "de", "hreflang_links": [{"lang": "de", "url": "https://demo-city.example.org/tiles/energy"}], "site_name": "Demo City", "found": true, "noindex": false, "json_ld": {"@context": "https://schema.org", "@type": "Dataset", "name": "Energy"}, "redirect": null}
     * @response 200 scenario="Unknown path" {"title": "Demo City", "description": "", "image": null, "image_alt": null, "image_width": null, "image_height": null, "canonical_url": "https://demo-city.example.org/unknown", "og_type": "website", "locale": "de", "hreflang_links": [], "site_name": "Demo City", "found": false, "noindex": false, "json_ld": null, "redirect": null}
     */
    public function show(Request $request, MetaTagService $service): JsonResponse
    {
        $request->validate([
            'path' => 'required|string|max:500',
        ]);

        $path = $request->query('path');
        $meta = $service->resolve($path, $request->getHost());

        return response()->json([
            ...$meta->toArray(),
            'found' => $meta->found,
            'noindex' => ! app(GeneralSettings::class)->indexingAllowed(),
            'json_ld' => $meta->jsonLd,
            'redirect' => $service->englishRedirect($path),
        ])
            ->setPrivate()
            ->setMaxAge(300);
    }
}
