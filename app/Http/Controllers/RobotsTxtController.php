<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Services\MetaTagService;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RobotsTxtController extends Controller
{
    // The API stays open: Google renders the SPA and needs it. Embeds duplicate tile pages.
    // "/livewire" without slash: Livewire 4 serves from /livewire-<hash>/.
    public function __invoke(Request $request, GeneralSettings $settings, MetaTagService $meta): Response
    {
        $body = $settings->indexingAllowed()
            ? "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /filament/\nDisallow: /livewire\nDisallow: /embed/\nDisallow: /en/embed/\n"
                .'Sitemap: '.$meta->buildCanonicalUrl('/sitemap.xml', $request->getHost())."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
