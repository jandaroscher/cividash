<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Rendering;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use stdClass;
use Throwable;

/**
 * Asks the optional Node renderer for the HTML of a public page.
 *
 * Returns null whenever rendering is off or fails; the page then loads
 * client-side as before, so the renderer can never take the site down.
 */
class ServerRenderer
{
    /** After a failure the renderer is skipped this long, so a slow or overloaded renderer cannot tie up every PHP worker. */
    private const PAUSE_SECONDS = 30;

    private const PAUSE_KEY = 'dashboard.ssr.paused';

    /**
     * @param  array{slug: string, name: ?string, theme_slug: ?string}  $tenant
     * @return array{html: string, teleports: string, state: stdClass, themeCss: string}|null
     */
    public function render(Request $request, array $tenant): ?array
    {
        $baseUrl = config('dashboard.ssr.url');
        if (! $baseUrl || Cache::has(self::PAUSE_KEY)) {
            return null;
        }

        try {
            $response = Http::timeout(config('dashboard.ssr.timeout'))
                ->connectTimeout(1)
                ->post(rtrim($baseUrl, '/').'/render', [
                    // Pages render the same for any query string; leaving it out keeps tracking links on the cache.
                    'url' => '/'.ltrim($request->path(), '/'),
                    'origin' => $request->getSchemeAndHttpHost(),
                    'tenant' => $tenant,
                    // The renderer calls the API on the visitor's behalf; their IP keeps rate limits per visitor.
                    'ip' => $request->ip(),
                ]);
        } catch (Throwable $e) {
            Log::warning('Server-side rendering failed, serving the client-only page', ['error' => $e->getMessage()]);
            Cache::put(self::PAUSE_KEY, true, self::PAUSE_SECONDS);

            return null;
        }

        // Objects, not arrays: an empty store object must reach the browser as {} rather than [].
        $result = $response->object();
        if (! $response->successful() || ! is_string($result->html ?? null) || ! ($result->state ?? null) instanceof stdClass) {
            Log::warning('Server-side rendering failed, serving the client-only page', ['status' => $response->status()]);
            Cache::put(self::PAUSE_KEY, true, self::PAUSE_SECONDS);

            return null;
        }

        return [
            'html' => $result->html,
            'teleports' => is_string($result->teleports ?? null) ? $result->teleports : '',
            'state' => $result->state,
            'themeCss' => is_string($result->themeCss ?? null) ? $result->themeCss : '',
        ];
    }
}
