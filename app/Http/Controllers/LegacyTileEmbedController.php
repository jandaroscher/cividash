<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Models\Tile;
use Illuminate\Http\RedirectResponse;

/**
 * Sends embed links of a replaced legacy dashboard (/embed/{id}, /en/embed/{id})
 * to the current embed page of the same tile.
 */
class LegacyTileEmbedController extends Controller
{
    public function __invoke(string $legacyId, string $locale): RedirectResponse
    {
        // More digits would overflow the integer column.
        abort_if(strlen($legacyId) > 18, 404);

        $tile = Tile::where('is_public', true)->where('legacy_id', (int) $legacyId)->firstOrFail();

        $slug = (string) ($tile->getTranslation('slug', $locale, false)
            ?: $tile->getTranslation('slug', 'de', false));
        abort_if($slug === '', 404);

        $prefix = $locale === 'en' ? '/en' : '';

        // Slugs can be edited later, so browsers may cache the redirect for a day only.
        return redirect()->to($prefix.'/embed/tiles/'.rawurlencode($slug), 301)
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
