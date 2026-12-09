<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Tile;
use App\Services\MetaTagService;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function __invoke(Request $request, GeneralSettings $settings, MetaTagService $meta): Response
    {
        abort_unless($settings->search_indexing, 404);

        $locales = $settings->english_translation_active ? ['de', 'en'] : ['de'];
        $url = fn (string $path) => $meta->buildCanonicalUrl($path, $request->getHost());
        $encodeSegments = fn (string $path) => implode('/', array_map('rawurlencode', explode('/', $path)));

        $tiles = Tile::query()->where('is_public', true)->orderBy('position')->orderBy('id')->get();
        $pages = Page::query()->where('is_public', true)->where('layout', '!=', 'landingpage')->orderBy('id')->get();
        $landing = Page::query()->where('is_public', true)->where('layout', 'landingpage')->first();

        // One entry per page; each lists all language versions as alternates.
        $entries = [
            ['paths' => ['de' => '/', 'en' => '/en'], 'lastmod' => $landing?->updated_at],
            ['paths' => ['de' => '/tiles', 'en' => '/en/tiles'], 'lastmod' => $tiles->max('updated_at')],
            ...$tiles->map(fn (Tile $tile) => [
                'paths' => collect($locales)->mapWithKeys(fn ($locale) => [$locale => ($locale === 'en' ? '/en/tiles/' : '/tiles/')
                    // The whole slug is one path segment: editors may type "/" into it.
                    .rawurlencode((string) ($tile->getTranslation('slug', $locale, false) ?: $tile->getTranslation('slug', 'de', false)))])->all(),
                'lastmod' => collect([$tile->updated_at, $tile->last_synced_at])->filter()->max(),
            ]),
            ...$pages->map(fn (Page $page) => [
                'paths' => collect($locales)->mapWithKeys(fn ($locale) => [$locale => $encodeSegments($page->getUrl(['locale' => $locale]))])->all(),
                'lastmod' => $page->updated_at,
            ]),
        ];

        $urls = [];
        foreach ($entries as $entry) {
            $alternates = collect($locales)->mapWithKeys(fn ($locale) => [$locale => $url($entry['paths'][$locale])]);
            foreach ($alternates as $loc) {
                $urls[] = [
                    'loc' => $loc,
                    'lastmod' => $entry['lastmod'] instanceof Carbon ? $entry['lastmod']->toAtomString() : null,
                    'alternates' => count($locales) > 1 ? [...$alternates, 'x-default' => $alternates['de']] : [],
                ];
            }
        }

        // Not in the view: Blade compiles to PHP, where the closing tag of the declaration ends PHP mode.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".trim(view('sitemap', ['urls' => $urls])->render())."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
