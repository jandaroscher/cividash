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
    public function __invoke(int $legacyId, string $locale): RedirectResponse
    {
        $tile = Tile::where('is_public', true)->where('legacy_id', $legacyId)->firstOrFail();

        $slug = $tile->getTranslation('slug', $locale, false)
            ?: $tile->getTranslation('slug', 'de', false);
        $prefix = $locale === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/embed/tiles/{$slug}", 301);
    }
}
