<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Spa;

use App\Models\MetricDefinition;
use App\Models\MetricValue;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\Tile;
use App\Models\TimePeriod;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SitemapAndStructuredDataTest extends TestCase
{
    use RefreshDatabase;

    private function settings(array $values): void
    {
        $settings = app(GeneralSettings::class);
        foreach ($values as $key => $value) {
            $settings->{$key} = $value;
        }
        $settings->save();
        app()->forgetInstance(GeneralSettings::class);
    }

    /** @return list<array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        return array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
    }

    /** A slug saved before slugs were normalised. */
    private function legacySlashSlug(Tile $tile): Tile
    {
        DB::table('tiles')->where('id', $tile->id)->update(['slug' => json_encode(['de' => 'rad/fuß', 'en' => 'electricity'])]);

        return $tile->refresh();
    }

    private function tileWithFigures(array $attributes = []): Tile
    {
        $tile = Tile::create($attributes + [
            'title' => ['de' => 'Strom', 'en' => 'Electricity'],
            'slug' => ['de' => 'strom', 'en' => 'electricity'],
            'description' => ['de' => '<p>Wie viel Strom die Stadtverwaltung in ihren eigenen Gebäuden verbraucht.</p>', 'en' => '<p>Electricity used in municipal buildings.</p>'],
        ]);
        $lead = MetricDefinition::factory()->forTile($tile)->create([
            'label' => ['de' => 'Stromverbrauch', 'en' => 'Electricity use'],
            'unit' => ['de' => 'MWh', 'en' => 'MWh'],
            'indicator_type' => 'big',
            'sort_order' => 1,
        ]);
        $share = MetricDefinition::factory()->forTile($tile)->create([
            'label' => ['de' => 'Anteil Ökostrom', 'en' => 'Green share'],
            'unit' => ['de' => '%', 'en' => '%'],
            'indicator_type' => 'small',
            'sort_order' => 2,
        ]);
        foreach (['2019' => 1500, '2023' => 1234.5] as $year => $value) {
            $period = TimePeriod::create(['tile_id' => $tile->id, 'period_key' => $year, 'label' => $year, 'granularity' => 'year', 'sort' => (int) $year, 'tenant_id' => $tile->tenant_id]);
            MetricValue::create(['metric_definition_id' => $lead->id, 'time_period_id' => $period->id, 'value' => $value, 'is_active' => true, 'tenant_id' => $tile->tenant_id]);
            MetricValue::create(['metric_definition_id' => $share->id, 'time_period_id' => $period->id, 'value' => 40, 'is_active' => true, 'tenant_id' => $tile->tenant_id]);
        }

        return $tile;
    }

    public function test_the_sitemap_stays_closed_while_indexing_is_off(): void
    {
        $this->get('/sitemap.xml')->assertNotFound();
        $this->assertStringNotContainsString('Sitemap:', $this->get('/robots.txt')->getContent());
    }

    public function test_robots_txt_points_to_the_sitemap_once_indexing_is_on(): void
    {
        $this->settings(['search_indexing' => true]);

        $this->assertStringContainsString("Sitemap: http://localhost/sitemap.xml\n", $this->get('/robots.txt')->getContent());
    }

    public function test_the_sitemap_lists_every_public_url_in_both_languages(): void
    {
        $this->settings(['search_indexing' => true]);
        Tile::create(['title' => ['de' => 'Energie'], 'slug' => ['de' => 'energie', 'en' => 'energy']]);
        Tile::create(['title' => ['de' => 'Intern'], 'slug' => ['de' => 'intern'], 'is_public' => false]);
        Page::create(['title' => ['de' => 'Impressum'], 'slug' => ['de' => 'impressum', 'en' => 'imprint'], 'blocks' => ['de' => []], 'layout' => 'default', 'is_public' => true]);
        Page::create(['title' => ['de' => 'Start'], 'slug' => ['de' => '/', 'en' => '/'], 'blocks' => ['de' => []], 'layout' => 'landingpage', 'is_public' => true]);
        Page::create(['title' => ['de' => 'Entwurf'], 'slug' => ['de' => 'entwurf'], 'blocks' => ['de' => []], 'layout' => 'default', 'is_public' => false]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->registerXPathNamespace('x', 'http://www.w3.org/1999/xhtml');
        $locs = array_map('strval', $xml->xpath('//s:loc'));

        foreach (['/', '/en', '/tiles', '/en/tiles', '/tiles/energie', '/en/tiles/energy', '/impressum', '/en/imprint'] as $path) {
            $this->assertContains(rtrim('http://localhost'.$path, '/'), array_map(fn ($l) => rtrim($l, '/'), $locs), $path);
        }
        $this->assertCount(8, $locs);
        $this->assertStringNotContainsString('intern', $response->getContent());
        $this->assertStringNotContainsString('entwurf', $response->getContent());

        $alternates = $xml->xpath('//s:url[s:loc="http://localhost/tiles/energie"]/x:link');
        $this->assertSame(
            ['de' => 'http://localhost/tiles/energie', 'en' => 'http://localhost/en/tiles/energy', 'x-default' => 'http://localhost/tiles/energie'],
            collect($alternates)->mapWithKeys(fn ($l) => [(string) $l['hreflang'] => (string) $l['href']])->all(),
        );
        $this->assertNotEmpty($xml->xpath('//s:url[s:loc="http://localhost/tiles/energie"]/s:lastmod'));
    }

    public function test_the_sitemap_lists_only_urls_the_frontend_resolves(): void
    {
        $this->settings(['search_indexing' => true]);
        Page::query()->delete();
        $private = Page::create(['title' => ['de' => 'Kontakt'], 'slug' => ['de' => 'kontakt', 'en' => 'contact'], 'blocks' => ['de' => []], 'layout' => 'default', 'is_public' => false]);
        Page::create(['title' => ['de' => 'Team'], 'slug' => ['de' => 'team', 'en' => 'team'], 'blocks' => ['de' => []], 'layout' => 'default', 'is_public' => true, 'parent_id' => $private->id]);
        Page::create(['title' => ['de' => 'Impressum'], 'slug' => ['de' => 'impressum'], 'blocks' => ['de' => []], 'layout' => 'default', 'is_public' => true]);

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString('team', $body);
        $this->assertStringContainsString('<loc>http://localhost/impressum</loc>', $body);
        $this->assertStringNotContainsString('/en/impressum', $body);
        // No root page: the home page would only show an error.
        $this->assertStringNotContainsString('<loc>http://localhost/</loc>', $body);
        $this->assertStringContainsString('<loc>http://localhost/en/tiles</loc>', $body);
    }

    public function test_a_legacy_tile_slug_with_a_slash_stays_one_url_segment(): void
    {
        $this->settings(['search_indexing' => true, 'english_translation_active' => false]);
        $tile = $this->legacySlashSlug($this->tileWithFigures());

        $this->assertStringContainsString('<loc>http://localhost/tiles/rad%2Ffu%C3%9F</loc>', $this->get('/sitemap.xml')->getContent());
        $dataset = collect($this->jsonLd($this->get('/tiles/rad%2Ffu%C3%9F')->assertOk()->getContent()))->firstWhere('@type', 'Dataset');
        $this->assertSame('http://localhost/api/v1/tiles/rad%2Ffu%C3%9F/export?format=csv&locale=de', $dataset['distribution'][0]['contentUrl']);
        $this->get('/api/v1/tiles/rad%2Ffu%C3%9F/export?format=csv&locale=de')->assertOk();
    }

    public function test_a_download_link_exports_its_own_tile_even_if_another_slug_is_its_id(): void
    {
        $this->settings(['search_indexing' => true, 'english_translation_active' => false]);
        $tile = $this->legacySlashSlug($this->tileWithFigures());
        Tile::create(['title' => ['de' => 'Wasser'], 'slug' => ['de' => (string) $tile->id]]);

        $dataset = collect($this->jsonLd($this->get('/tiles/rad%2Ffu%C3%9F')->getContent()))->firstWhere('@type', 'Dataset');
        $json = $this->get(str_replace('format=csv', 'format=json', $dataset['distribution'][0]['contentUrl']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Strom', $json);
        $this->assertStringNotContainsString('Wasser', $json);
    }

    public function test_changed_figures_count_as_a_tile_change(): void
    {
        $this->settings(['search_indexing' => true, 'english_translation_active' => false]);
        $this->travelTo(now()->subYear());
        $this->tileWithFigures();
        $this->travelBack();
        MetricValue::query()->first()->update(['value' => 99]);

        $body = $this->get('/sitemap.xml')->getContent();
        $dataset = collect($this->jsonLd($this->get('/tiles/strom')->getContent()))->firstWhere('@type', 'Dataset');

        $this->assertStringContainsString('<lastmod>'.now()->format('Y-m-d'), $body);
        $this->assertStringStartsWith(now()->format('Y-m-d'), $dataset['dateModified']);
    }

    public function test_temporal_coverage_skips_periods_without_figures(): void
    {
        $tile = $this->tileWithFigures();
        TimePeriod::create(['tile_id' => $tile->id, 'period_key' => '2030', 'label' => '2030', 'granularity' => 'year', 'sort' => 2030, 'tenant_id' => $tile->tenant_id]);

        $dataset = collect($this->jsonLd($this->get('/tiles/strom')->getContent()))->firstWhere('@type', 'Dataset');

        $this->assertSame('2019/2023', $dataset['temporalCoverage']);
    }

    public function test_paragraphs_stay_apart_in_generated_text(): void
    {
        $this->tileWithFigures(['description' => ['de' => '<p>Strom der Stadt.</p><p>Gemessen in <strong>eigenen</strong> Gebäuden, jedes Jahr neu erhoben.</p>']]);

        $dataset = collect($this->jsonLd($this->get('/tiles/strom')->getContent()))->firstWhere('@type', 'Dataset');

        $this->assertSame('Strom der Stadt. Gemessen in eigenen Gebäuden, jedes Jahr neu erhoben.', $dataset['description']);
    }

    public function test_the_sitemap_leaves_out_english_while_it_is_off(): void
    {
        $this->settings(['search_indexing' => true, 'english_translation_active' => false]);
        Tile::create(['title' => ['de' => 'Energie'], 'slug' => ['de' => 'energie', 'en' => 'energy']]);

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString('localhost/en', $body);
        $this->assertStringNotContainsString('hreflang', $body);
        $this->assertStringContainsString('<loc>http://localhost/tiles/energie</loc>', $body);
    }

    public function test_sitemap_urls_are_escaped(): void
    {
        $this->settings(['search_indexing' => true, 'english_translation_active' => false]);
        Tile::create(['title' => ['de' => 'Fuß & Rad'], 'slug' => ['de' => 'fuß & rad']]);

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>http://localhost/tiles/fu%C3%9F%20%26%20rad</loc>', $body);
        $this->get('/tiles/fu%C3%9F%20%26%20rad')->assertOk();
    }

    public function test_a_tile_page_describes_its_figures_as_a_dataset(): void
    {
        $this->tileWithFigures();

        $html = $this->get('/tiles/strom')->assertOk()->getContent();
        $dataset = collect($this->jsonLd($html))->firstWhere('@type', 'Dataset');

        $this->assertNotNull($dataset);
        $this->assertSame('Strom', $dataset['name']);
        $this->assertSame('http://localhost/tiles/strom', $dataset['url']);
        $this->assertSame('de', $dataset['inLanguage']);
        $this->assertSame('2019/2023', $dataset['temporalCoverage']);
        $this->assertGreaterThanOrEqual(50, mb_strlen($dataset['description']));
        $this->assertStringNotContainsString('<p>', $dataset['description']);
        $this->assertSame(
            [['@type' => 'PropertyValue', 'name' => 'Stromverbrauch', 'unitText' => 'MWh'], ['@type' => 'PropertyValue', 'name' => 'Anteil Ökostrom', 'unitText' => '%']],
            $dataset['variableMeasured'],
        );
        $this->assertSame(
            ['text/csv', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/xml', 'application/json'],
            array_column($dataset['distribution'], 'encodingFormat'),
        );
        $this->assertSame('http://localhost/api/v1/tiles/strom/export?format=csv&locale=de', $dataset['distribution'][0]['contentUrl']);
        $this->get('/api/v1/tiles/strom/export?format=csv&locale=de')->assertOk();
    }

    public function test_a_short_tile_description_is_completed_with_the_figures_it_shows(): void
    {
        $this->tileWithFigures(['description' => ['de' => 'Strom.']]);

        $dataset = collect($this->jsonLd($this->get('/tiles/strom')->getContent()))->firstWhere('@type', 'Dataset');

        $this->assertGreaterThanOrEqual(50, mb_strlen($dataset['description']));
        $this->assertStringContainsString('Stromverbrauch', $dataset['description']);
    }

    public function test_a_tile_without_enough_text_for_a_dataset_carries_none(): void
    {
        Tile::create(['title' => ['de' => ''], 'slug' => ['de' => 'leer']]);

        $this->assertSame([], $this->jsonLd($this->get('/tiles/leer')->assertOk()->getContent()));
    }

    public function test_the_sitemap_stays_closed_while_the_site_is_offline(): void
    {
        $this->settings(['search_indexing' => true, 'site_active' => false]);

        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_the_sitemap_stays_closed_where_the_environment_locks_indexing(): void
    {
        config(['dashboard.search_indexing' => false]);
        $this->settings(['search_indexing' => true]);

        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_the_home_page_names_the_website(): void
    {
        $this->settings(['site_name' => 'Nachhaltigkeit </script><b>']);

        $html = $this->get('/')->assertOk()->getContent();
        $website = collect($this->jsonLd($html))->firstWhere('@type', 'WebSite');

        $this->assertSame('Nachhaltigkeit </script><b>', $website['name']);
        $this->assertSame('http://localhost', rtrim($website['url'], '/'));
        $this->assertStringNotContainsString('</script><b>', $html);
    }

    public function test_unknown_urls_carry_no_structured_data(): void
    {
        $this->assertSame([], $this->jsonLd($this->get('/tiles/gibt-es-nicht')->getContent()));
    }

    public function test_a_tile_without_meta_description_leads_with_its_latest_figure(): void
    {
        $this->tileWithFigures();

        $html = $this->get('/tiles/strom')->getContent();
        preg_match('#<meta name="description" content="([^"]*)">#', $html, $m);
        $description = html_entity_decode($m[1]);

        $this->assertStringStartsWith('Stromverbrauch 2023: 1.234,5 MWh. Wie viel Strom', $description);
        $this->assertStringNotContainsString('<', $description);
        $this->assertLessThanOrEqual(160, mb_strlen($description));
    }

    public function test_a_long_fallback_description_is_cut_at_a_word(): void
    {
        $this->tileWithFigures(['description' => ['de' => str_repeat('Langer Beschreibungstext ', 20)]]);

        preg_match('#<meta name="description" content="([^"]*)">#', $this->get('/tiles/strom')->getContent(), $m);
        $description = html_entity_decode($m[1]);

        $this->assertLessThanOrEqual(160, mb_strlen($description));
        $this->assertMatchesRegularExpression('/(Beschreibungstext|Langer)…$/u', $description);
    }

    public function test_an_editor_meta_description_still_wins(): void
    {
        $this->tileWithFigures(['meta_description' => ['de' => 'Eigener Text']]);

        $this->get('/tiles/strom')->assertSee('<meta name="description" content="Eigener Text">', false);
    }

    public function test_the_api_hands_out_the_same_structured_data_as_the_page(): void
    {
        $this->tileWithFigures();

        $fromPage = $this->jsonLd($this->get('/tiles/strom')->getContent());
        $fromApi = $this->getJson('/api/v1/og-meta?path=/tiles/strom')->assertOk()->json('json_ld');

        $this->assertNotEmpty($fromPage);
        $this->assertSame($fromPage, [$fromApi]);
    }

    public function test_the_api_finds_a_legacy_tile_slug_with_a_slash(): void
    {
        $tile = $this->legacySlashSlug($this->tileWithFigures());

        $this->assertSame($tile->id, $this->getJson('/api/v1/tiles/rad%2Ffu%C3%9F?locale=de')->assertOk()->json('data.id'));
    }

    public function test_a_tile_called_export_is_still_a_tile(): void
    {
        $tile = $this->tileWithFigures(['slug' => ['de' => 'export', 'en' => 'export']]);

        $this->assertSame($tile->id, $this->getJson('/api/v1/tiles/export?locale=de')->assertOk()->json('data.id'));
        $this->get('/api/v1/tiles/export/export?format=csv&locale=de')->assertOk();
    }

    public function test_meta_text_does_not_borrow_the_other_language(): void
    {
        $this->tileWithFigures(['meta_description' => ['en' => 'English only']]);

        $this->assertSame('English only', $this->getJson('/api/v1/tiles/electricity?locale=en')->json('data.meta.description'));
        $this->assertEmpty($this->getJson('/api/v1/tiles/strom?locale=de')->json('data.meta.description'));
    }

    public function test_a_foreign_host_on_the_default_dashboard_stays_out_of_search_engines(): void
    {
        $this->settings(['search_indexing' => true]);
        Tenant::where('slug', 'default')->update(['domain' => 'dashboard.example.org']);

        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('http://mirror.example.net/robots.txt')->getContent());
        $this->get('http://mirror.example.net/sitemap.xml')->assertNotFound();
        $this->assertStringContainsString("Allow: /\n", $this->get('http://dashboard.example.org/robots.txt')->getContent());
        $this->get('http://dashboard.example.org/sitemap.xml')->assertOk();
        $this->get('http://mirror.example.net/')->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_a_seeded_domain_with_www_and_capitals_stays_indexable(): void
    {
        $this->settings(['search_indexing' => true]);
        Tenant::where('slug', 'default')->update(['domain' => 'www.Dashboard.example.org']);

        $this->assertStringContainsString("Allow: /\n", $this->get('http://dashboard.example.org/robots.txt')->getContent());
        $this->assertStringContainsString("Allow: /\n", $this->get('http://www.dashboard.example.org/robots.txt')->getContent());
    }
}
