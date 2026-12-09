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
    public function show(Request $request, MetaTagService $service): JsonResponse
    {
        $request->validate([
            'path' => 'required|string|max:500',
        ]);

        $meta = $service->resolve(
            $request->query('path'),
            $request->getHost()
        );

        // Everything the HTML shell of the SPA carries, so a frontend served without
        // this application can build the same head and status code.
        return response()->json([
            ...$meta->toArray(),
            'found' => $meta->found,
            'noindex' => ! app(GeneralSettings::class)->indexingAllowed(),
            'json_ld' => $meta->jsonLd,
        ])
            ->setPrivate()
            ->setMaxAge(300);
    }
}
