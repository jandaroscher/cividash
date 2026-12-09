<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Models\MetricValue;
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
        abort_unless($settings->indexingAllowed() && $settings->site_active, 404);

        $locales = $settings->english_translation_active ? ['de', 'en'] : ['de'];
        $url = fn (string $path) => $meta->buildCanonicalUrl($path, $request->getHost());
        $encodeSegments = fn (string $path) => implode('/', array_map('rawurlencode', explode('/', $path)));

        $tiles = Tile::query()->where('is_public', true)->orderBy('position')->orderBy('id')->get();
        // Figures change without touching the tile row.
        $figuresChanged = MetricValue::query()
            ->join('metric_definitions', 'metric_definitions.id', '=', 'metric_values.metric_definition_id')
            ->groupBy('metric_definitions.tile_id')
            ->selectRaw('metric_definitions.tile_id, max(metric_values.updated_at) as changed')
            ->pluck('changed', 'tile_id');
        $tileLastmod = fn (Tile $tile) => collect([$tile->updated_at, $tile->last_synced_at, $figuresChanged[$tile->id] ?? null])
            ->filter()->map(fn ($date) => Carbon::parse($date))->max();

        $pages = Page::query()->orderBy('id')->get()->keyBy('id');
        $isRoot = fn (Page $page) => in_array($page->getTranslation('slug', 'de', false), ['/', 'home'], true)
            || in_array($page->getTranslation('slug', 'en', false), ['/', 'home'], true);
        $root = $pages->first(fn (Page $page) => $page->is_public && $isRoot($page));
        // The SPA resolves a nested page through its parents, and English only through English slugs.
        $chain = function (Page $page) use ($pages) {
            $chain = collect([$page]);
            while ($page->parent_id && ($page = $pages->get($page->parent_id))) {
                $chain->push($page);
            }

            return $chain;
        };
        $pageLocales = fn (Page $page) => array_values(array_filter($locales, fn ($locale) => $locale === 'de'
            || $chain($page)->every(fn (Page $p) => $p->getTranslation('slug', 'en', false))));

        $entries = [
            ...($root ? [['paths' => array_intersect_key(['de' => '/', 'en' => '/en'], array_flip($locales)), 'lastmod' => $root->updated_at]] : []),
            ['paths' => array_intersect_key(['de' => '/tiles', 'en' => '/en/tiles'], array_flip($locales)), 'lastmod' => $tiles->map($tileLastmod)->filter()->max()],
            ...$tiles->map(fn (Tile $tile) => [
                'paths' => collect($locales)->mapWithKeys(fn ($locale) => [$locale => ($locale === 'en' ? '/en/tiles/' : '/tiles/')
                    // One path segment, as the tile route matches it, even if an editor typed "/".
                    .rawurlencode(trim((string) ($tile->getTranslation('slug', $locale, false) ?: $tile->getTranslation('slug', 'de', false)), '/'))])->all(),
                'lastmod' => $tileLastmod($tile),
            ]),
            ...$pages->filter(fn (Page $page) => ! $isRoot($page) && $chain($page)->every(fn (Page $p) => $p->is_public))
                ->map(fn (Page $page) => [
                    'paths' => collect($pageLocales($page))->mapWithKeys(fn ($locale) => [$locale => $encodeSegments($page->getUrl(['locale' => $locale]))])->all(),
                    'lastmod' => $page->updated_at,
                ])->values(),
        ];

        $urls = [];
        foreach ($entries as $entry) {
            $alternates = collect($entry['paths'])->map($url);
            foreach ($alternates as $loc) {
                $urls[] = [
                    'loc' => $loc,
                    'lastmod' => $entry['lastmod'] instanceof Carbon ? $entry['lastmod']->toAtomString() : null,
                    'alternates' => $alternates->count() > 1 ? [...$alternates, 'x-default' => $alternates['de']] : [],
                ];
            }
        }

        // Not in the view: Blade compiles to PHP, where the closing tag of the declaration ends PHP mode.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".trim(view('sitemap', ['urls' => $urls])->render())."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
