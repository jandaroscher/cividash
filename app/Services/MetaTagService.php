<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services;

use App\Models\MetricValue;
use App\Models\Page;
use App\Models\Tile;
use App\Models\TimePeriod;
use App\Services\Media\MediaLibrary;
use App\Services\Sharing\TileShareImage;
use App\Settings\GeneralSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class MetaTagService
{
    public function __construct(
        protected GeneralSettings $generalSettings,
        protected TileShareImage $shareImage,
    ) {}

    /**
     * Resolve OG meta data for a given URL path.
     */
    public function resolve(string $path, ?string $host = null): MetaTagData
    {
        // Strip query string if accidentally included
        $path = strtok($path, '?') ?: '/';

        // Normalize path: ensure leading slash, strip trailing slash
        $path = '/'.ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        // Detect locale from path
        $locale = $this->detectLocale($path);

        // Strip locale prefix to get clean path
        $cleanPath = $this->stripLocalePrefix($path);

        // Route matching (same priority as Vue Router)
        $meta = $this->matchRoute($cleanPath, $locale, $host);

        return $meta;
    }

    protected function detectLocale(string $path): string
    {
        if (preg_match('#^/en(/|$)#', $path)) {
            return 'en';
        }

        return 'de';
    }

    protected function stripLocalePrefix(string $path): string
    {
        if (preg_match('#^/en(/.*|$)#', $path, $matches)) {
            $stripped = $matches[1] ?? '/';

            return $stripped === '' ? '/' : $stripped;
        }

        return $path;
    }

    protected function matchRoute(string $cleanPath, string $locale, ?string $host): MetaTagData
    {
        // Home page
        if ($cleanPath === '/') {
            return $this->resolveForHome($locale, $host);
        }

        // Tiles list
        if ($cleanPath === '/tiles') {
            return $this->resolveForTilesList($locale, $host);
        }

        // Tile detail: /tiles/{slug}, also embedded as /embed/tiles/{slug}
        if (preg_match('#^(?:/embed)?/tiles/([^/]+)$#', $cleanPath, $matches)) {
            // Decode only the captured segment: slugs are free text and may contain "/" or "?".
            return $this->resolveForTile(rawurldecode($matches[1]), $locale, $host);
        }

        // CMS page: /{slug+}
        $slugPath = rawurldecode(ltrim($cleanPath, '/'));
        if ($slugPath !== '') {
            return $this->resolveForPage($slugPath, $locale, $host);
        }

        return $this->getDefaults($locale, $host);
    }

    public function resolveForHome(string $locale, ?string $host = null): MetaTagData
    {
        // Find the landing page (layout = 'landingpage')
        $page = Page::where('layout', 'landingpage')
            ->where('is_public', true)
            ->first();

        $meta = $page
            ? $this->buildFromPage($page, $locale, '/', $host)
            : $this->getDefaults($locale, $host);

        return $meta->withJsonLd([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $meta->siteName,
            'url' => $meta->canonicalUrl,
            'inLanguage' => $locale,
        ]);
    }

    public function resolveForTilesList(string $locale, ?string $host = null): MetaTagData
    {
        $siteName = $this->getSiteName();
        $title = $locale === 'en'
            ? "Tiles - {$siteName}"
            : "Kacheln - {$siteName}";

        $path = $locale === 'en' ? '/en/tiles' : '/tiles';

        return new MetaTagData(
            title: $title,
            description: '',
            image: null,
            canonicalUrl: $this->buildCanonicalUrl($path, $host),
            ogType: 'website',
            locale: $locale,
            hreflangLinks: $this->buildSimpleHreflangLinks('/tiles', '/en/tiles', $host),
            siteName: $siteName,
        );
    }

    public function resolveForTile(string $slug, string $locale, ?string $host = null): MetaTagData
    {
        $tile = Tile::whereTranslation('slug', $locale, $slug)
            ->where('is_public', true)
            ->first();

        // Fallback: try finding by any locale slug
        if (! $tile) {
            $tile = Tile::where('is_public', true)
                ->where(fn ($q) => $q->whereTranslation('slug', 'de', $slug)->orWhere(
                    fn ($q2) => $q2->whereTranslation('slug', 'en', $slug)
                ))
                ->first();
        }

        if (! $tile) {
            return $this->getDefaults($locale, $host, found: false);
        }

        return $this->buildFromTile($tile, $locale, $host);
    }

    public function resolveForPage(string $slugPath, string $locale, ?string $host = null): MetaTagData
    {
        $page = $this->findPageBySlugPath($slugPath, $locale);

        if (! $page) {
            return $this->getDefaults($locale, $host, found: false);
        }

        // Use the page's resolved URL for canonical (not the raw request slug)
        $path = $page->getUrl(['locale' => $locale]);

        return $this->buildFromPage($page, $locale, $path, $host);
    }

    protected function buildFromTile(Tile $tile, string $locale, ?string $host): MetaTagData
    {
        $siteName = $this->getSiteName();

        $metaTitle = $tile->getTranslation('meta_title', $locale, false);
        $fallbackTitle = $tile->getTranslation('title', $locale, false)
            ?: $tile->getTranslation('title', 'de', false);
        $title = $metaTitle ?: $fallbackTitle;
        if ($siteName && $title) {
            $title = "{$title} - {$siteName}";
        }

        // Costs several queries and a storage call; only needed for fallbacks.
        $shareContent = null;
        $content = function () use (&$shareContent, $tile, $locale) {
            return $shareContent ??= $this->shareImage->content($tile, $locale);
        };
        $description = $tile->getTranslation('meta_description', $locale, false)
            ?: $this->leadFigureDescription($content());

        // An uploaded meta image wins; otherwise a generated preview of the tile.
        $imageAlt = null;
        $imageWidth = null;
        $imageHeight = null;
        if ($tile->meta_image) {
            $image = app(MediaLibrary::class)->url($tile->meta_image);
        } else {
            $image = $this->buildCanonicalUrl(
                $this->shareImage->path($tile, $locale, $this->shareImage->version($content())),
                $host,
            );
            $imageAlt = $this->shareImage->alt($content());
            $imageWidth = TileShareImage::WIDTH;
            $imageHeight = TileShareImage::HEIGHT;
        }

        $path = $tile->getUrl(['locale' => $locale]);
        $canonicalUrl = $this->buildCanonicalUrl($path, $host);

        // Build hreflang links using the tile's own URL methods
        $dePath = $tile->getUrl(['locale' => 'de']);
        $enPath = $tile->getUrl(['locale' => 'en']);

        return new MetaTagData(
            title: $title ?: $siteName,
            description: $description,
            image: $image,
            canonicalUrl: $canonicalUrl,
            ogType: 'website',
            locale: $locale,
            hreflangLinks: $this->buildSimpleHreflangLinks($dePath, $enPath, $host),
            siteName: $siteName,
            imageAlt: $imageAlt,
            imageWidth: $imageWidth,
            imageHeight: $imageHeight,
            jsonLd: $this->buildDataset($tile, $locale, (string) $fallbackTitle, $siteName, $canonicalUrl, $host),
        );
    }

    /**
     * Snippet for tiles without an editor-written description: the figure the
     * tile opens on comes first, so it survives the cut.
     *
     * @param  array<string, mixed>  $content  TileShareImage::content()
     */
    protected function leadFigureDescription(array $content): string
    {
        $lead = $content['headline'];
        $figure = '';
        if ($lead) {
            $name = trim("{$lead['label']} {$lead['period']}");
            $figure = ($name !== '' ? "{$name}: " : '').trim("{$lead['value']} {$lead['unit']}").'. ';
        }

        return Str::limit(trim($figure.$content['description']), 155, '…', preserveWords: true);
    }

    /**
     * Null when Google would reject it: a dataset needs a name and 50 characters of description.
     *
     * @return array<string, mixed>|null
     */
    protected function buildDataset(Tile $tile, string $locale, string $name, string $siteName, string $url, ?string $host): ?array
    {
        $translate = fn ($model, string $field) => (string) ($model->getTranslation($field, $locale, false)
            ?: $model->getTranslation($field, 'de', false));

        $definitions = $tile->metricDefinitions()->where('is_active', true)->get();
        $values = MetricValue::query()
            ->whereIn('metric_definition_id', $definitions->pluck('id'))
            ->where('is_active', true)
            ->whereNotNull('value');
        $variables = $definitions
            ->map(fn ($definition) => array_filter([
                '@type' => 'PropertyValue',
                'name' => $translate($definition, 'label'),
                'unitText' => $translate($definition, 'unit'),
            ], fn ($value) => $value !== ''))
            ->all();

        $description = $this->shareImage->plainText($translate($tile, 'description'));
        if (mb_strlen($description) < 50 && $variables) {
            $list = implode(', ', array_column($variables, 'name'));
            $description = trim($description.' '.__('common.dataset.indicators', ['list' => $list], $locale));
        }
        if (mb_strlen($description) < 50) {
            $description = trim("{$description} {$name} – {$siteName}");
        }
        if ($name === '' || mb_strlen($description) < 50) {
            return null;
        }

        // Only periods with figures, as the export contains them.
        $periods = TimePeriod::query()->whereIn('id', (clone $values)->select('time_period_id'))->pluck('period_key')
            // Quarters ("2024-Q1") are no ISO 8601 date; the year is.
            ->map(fn ($key) => preg_replace('/^(\d{4})-Q\d$/', '$1', (string) $key))
            ->sort()->values();

        // The export resolves slugs before ids; only a "/" in the slug, which the route rejects, needs the id.
        $slug = $translate($tile, 'slug');
        $exportKey = $slug !== '' && ! str_contains($slug, '/') ? rawurlencode($slug) : $tile->id;
        $formats = [
            'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xml' => 'application/xml',
            'json' => 'application/json',
        ];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Dataset',
            'name' => $name,
            'description' => Str::limit($description, 4999, '…', preserveWords: true),
            'url' => $url,
            'inLanguage' => $locale,
            'isAccessibleForFree' => true,
            'dateModified' => collect([$tile->updated_at, $tile->last_synced_at, (clone $values)->max('updated_at')])
                ->filter()->map(fn ($date) => Carbon::parse($date))->max()?->toAtomString(),
            'temporalCoverage' => match ($periods->count()) {
                0 => null,
                1 => $periods->first(),
                default => $periods->first().'/'.$periods->last(),
            },
            'variableMeasured' => $variables ?: null,
            'distribution' => collect($formats)->map(fn ($mime, $format) => [
                '@type' => 'DataDownload',
                'encodingFormat' => $mime,
                'contentUrl' => $this->buildCanonicalUrl("/api/v1/tiles/{$exportKey}/export", $host)."?format={$format}&locale={$locale}",
            ])->values()->all(),
            'includedInDataCatalog' => [
                '@type' => 'DataCatalog',
                'name' => $siteName,
                'url' => $this->buildCanonicalUrl($locale === 'en' ? '/en/tiles' : '/tiles', $host),
            ],
        ], fn ($value) => $value !== null);
    }

    protected function buildFromPage(Page $page, string $locale, string $path, ?string $host): MetaTagData
    {
        $siteName = $this->getSiteName();

        $metaTitle = $page->getTranslation('meta_title', $locale, false);
        $fallbackTitle = $page->getTranslation('title', $locale, false)
            ?: $page->getTranslation('title', 'de', false);
        $title = $metaTitle ?: $fallbackTitle;

        // Don't append site name for the home page (landingpage layout)
        if ($page->layout !== 'landingpage' && $siteName && $title) {
            $title = "{$title} - {$siteName}";
        }

        $description = $page->getTranslation('meta_description', $locale, false) ?: '';
        $image = $page->og_image_url;

        $canonicalUrl = $this->buildCanonicalUrl($path, $host);

        // Build hreflang using the page's own URL methods
        $dePath = $page->getUrl(['locale' => 'de']);
        $enPath = $page->getUrl(['locale' => 'en']);

        return new MetaTagData(
            title: $title ?: $siteName,
            description: $description,
            image: $image,
            canonicalUrl: $canonicalUrl,
            ogType: 'website',
            locale: $locale,
            hreflangLinks: $this->buildSimpleHreflangLinks($dePath, $enPath, $host),
            siteName: $siteName,
        );
    }

    /**
     * Find a page by slug path, supporting both flat and nested (hierarchical) slugs.
     * For nested paths like "legal/datenschutz", tries the full path first, then
     * falls back to the last segment and verifies the resolved URL matches.
     */
    protected function findPageBySlugPath(string $slugPath, string $locale): ?Page
    {
        $locales = [$locale, $locale === 'en' ? 'de' : 'en'];

        foreach ($locales as $loc) {
            // Try exact slug match (works for flat, single-segment pages)
            $page = Page::whereTranslation('slug', $loc, $slugPath)
                ->where('is_public', true)
                ->first();

            if ($page) {
                return $page;
            }
        }

        // For nested paths: try matching the last segment, then verify the full URL
        if (str_contains($slugPath, '/')) {
            $lastSegment = basename($slugPath);
            $expectedPath = $locale === 'en' ? "/en/{$slugPath}" : "/{$slugPath}";

            foreach ($locales as $loc) {
                $candidates = Page::whereTranslation('slug', $loc, $lastSegment)
                    ->where('is_public', true)
                    ->get();

                foreach ($candidates as $candidate) {
                    $resolvedUrl = $candidate->getUrl(['locale' => $locale]);
                    if (rtrim($resolvedUrl, '/') === rtrim($expectedPath, '/')) {
                        return $candidate;
                    }
                }
            }
        }

        return null;
    }

    public function getDefaults(string $locale = 'de', ?string $host = null, bool $found = true): MetaTagData
    {
        $siteName = $this->getSiteName();
        $path = $locale === 'en' ? '/en' : '/';

        return new MetaTagData(
            title: $siteName,
            description: '',
            image: null,
            canonicalUrl: $this->buildCanonicalUrl($path, $host),
            ogType: 'website',
            locale: $locale,
            hreflangLinks: $this->buildSimpleHreflangLinks('/', '/en', $host),
            siteName: $siteName,
            found: $found,
        );
    }

    public function buildCanonicalUrl(string $path, ?string $host = null): string
    {
        $base = $this->getBaseUrl($host);

        // Ensure path starts with /
        $path = '/'.ltrim($path, '/');

        // Remove trailing slash except for root
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return rtrim($base, '/').$path;
    }

    /**
     * @return array<int, array{lang: string, url: string}>
     */
    protected function buildSimpleHreflangLinks(string $dePath, string $enPath, ?string $host): array
    {
        $base = $this->getBaseUrl($host);
        $base = rtrim($base, '/');

        if (! $this->englishActive()) {
            return [
                ['lang' => 'de', 'url' => $base.$dePath],
                ['lang' => 'x-default', 'url' => $base.$dePath],
            ];
        }

        return [
            ['lang' => 'de', 'url' => $base.$dePath],
            ['lang' => 'en', 'url' => $base.$enPath],
            ['lang' => 'x-default', 'url' => $base.$dePath],
        ];
    }

    protected function getBaseUrl(?string $host): string
    {
        // Try tenant domain first
        $tenant = $this->resolveCurrentTenant();

        if ($tenant && $tenant->domain) {
            $scheme = request()->getScheme();

            return "{$scheme}://{$tenant->domain}";
        }

        // If host is provided, use it
        if ($host) {
            $scheme = request()->getScheme();

            return "{$scheme}://{$host}";
        }

        return rtrim(config('app.url', 'http://localhost'), '/');
    }

    /**
     * German path an English path redirects to while English is switched off, else null.
     * Leading slashes are collapsed so "/en//host" cannot become a protocol-relative URL.
     */
    public function englishRedirect(string $path): ?string
    {
        $path = '/'.ltrim($path, '/');

        if ($this->englishActive() || ! preg_match('#^/en(/|\?|$)#', $path)) {
            return null;
        }

        return '/'.ltrim(substr($path, 3), '/');
    }

    protected function englishActive(): bool
    {
        return rescue(fn () => $this->generalSettings->english_translation_active, true, false);
    }

    protected function getSiteName(): string
    {
        try {
            $name = $this->generalSettings->site_name;

            return ! empty($name) ? $name : config('app.name', 'Dashboard');
        } catch (\Throwable) {
            return config('app.name', 'Dashboard');
        }
    }

    protected function resolveCurrentTenant(): ?object
    {
        $request = rescue(fn () => app('request'), null, false);

        return $request?->attributes?->get('resolved_tenant');
    }
}
