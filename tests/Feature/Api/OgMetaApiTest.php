<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Api;

use App\Models\Page;
use App\Models\Tile;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OgMetaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_og_meta_endpoint_returns_tile_data(): void
    {
        Tile::create([
            'title' => ['de' => 'Energie', 'en' => 'Energy'],
            'slug' => ['de' => 'energie', 'en' => 'energy'],
            'meta_title' => ['de' => 'Energie SEO', 'en' => 'Energy SEO'],
            'meta_description' => ['de' => 'Energieverbrauch', 'en' => 'Energy consumption'],
        ]);

        $response = $this->getJson('/api/v1/og-meta?path=/tiles/energie');

        $response->assertStatus(200);
        $response->assertJsonFragment(['locale' => 'de']);
        $response->assertJsonStructure([
            'title',
            'description',
            'image',
            'canonical_url',
            'og_type',
            'locale',
            'hreflang_links',
            'site_name',
        ]);
        $this->assertStringContainsString('Energie SEO', $response->json('title'));
    }

    public function test_og_meta_endpoint_returns_page_data(): void
    {
        Page::create([
            'title' => ['de' => 'Impressum', 'en' => 'Imprint'],
            'slug' => ['de' => 'impressum', 'en' => 'imprint'],
            'layout' => 'default',
            'meta_title' => ['de' => 'Impressum SEO', 'en' => ''],
            'meta_description' => ['de' => 'Rechtliche Infos', 'en' => ''],
            'blocks' => ['de' => [], 'en' => []],
        ]);

        $response = $this->getJson('/api/v1/og-meta?path=/impressum');

        $response->assertStatus(200);
        $this->assertStringContainsString('Impressum SEO', $response->json('title'));
    }

    public function test_og_meta_endpoint_handles_en_locale(): void
    {
        Tile::create([
            'title' => ['de' => 'Energie', 'en' => 'Energy'],
            'slug' => ['de' => 'energie', 'en' => 'energy'],
            'meta_title' => ['de' => '', 'en' => 'Energy SEO'],
            'meta_description' => ['de' => '', 'en' => ''],
        ]);

        $response = $this->getJson('/api/v1/og-meta?path=/en/tiles/energy');

        $response->assertStatus(200);
        $response->assertJsonFragment(['locale' => 'en']);
    }

    public function test_og_meta_endpoint_requires_path(): void
    {
        $response = $this->getJson('/api/v1/og-meta');

        $response->assertStatus(422);
    }

    public function test_og_meta_endpoint_returns_defaults_for_unknown_path(): void
    {
        $response = $this->getJson('/api/v1/og-meta?path=/nonexistent');

        $response->assertStatus(200);
        $response->assertJsonFragment(['og_type' => 'website']);
    }

    public function test_og_meta_endpoint_has_cache_headers(): void
    {
        $response = $this->getJson('/api/v1/og-meta?path=/tiles');

        $response->assertStatus(200);
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_og_meta_endpoint_strips_utm_from_canonical(): void
    {
        $response = $this->getJson('/api/v1/og-meta?path=/tiles?utm_source=twitter');

        $response->assertStatus(200);
        $this->assertStringNotContainsString('utm_source', $response->json('canonical_url'));
    }

    public function test_og_meta_tells_whether_the_path_exists(): void
    {
        Tile::create(['title' => ['de' => 'Energie'], 'slug' => ['de' => 'energie']]);

        $this->getJson('/api/v1/og-meta?path=/tiles/energie')->assertOk()->assertJsonPath('found', true);
        $this->getJson('/api/v1/og-meta?path=/tiles/gibt-es-nicht')->assertOk()->assertJsonPath('found', false);
        $this->getJson('/api/v1/og-meta?path=/tiles')->assertOk()->assertJsonPath('found', true)->assertJsonPath('json_ld', null);
    }

    public function test_og_meta_points_english_paths_to_german_while_english_is_off(): void
    {
        $this->getJson('/api/v1/og-meta?path=/en/tiles')->assertJsonPath('redirect', null);

        $settings = app(GeneralSettings::class);
        $settings->english_translation_active = false;
        $settings->save();
        app()->forgetInstance(GeneralSettings::class);

        $this->getJson('/api/v1/og-meta?path=/en/tiles?x=1')->assertJsonPath('redirect', '/tiles?x=1');
        $this->getJson('/api/v1/og-meta?path=/en')->assertJsonPath('redirect', '/');
        $this->getJson('/api/v1/og-meta?path=/en//evil.example')->assertJsonPath('redirect', '/evil.example');
        $this->getJson('/api/v1/og-meta?path=/entwurf')->assertJsonPath('redirect', null);
    }

    public function test_og_meta_keeps_search_engines_out_until_the_dashboard_allows_them(): void
    {
        $this->getJson('/api/v1/og-meta?path=/tiles')->assertJsonPath('noindex', true);

        $settings = app(GeneralSettings::class);
        $settings->search_indexing = true;
        $settings->save();
        app()->forgetInstance(GeneralSettings::class);

        $this->getJson('/api/v1/og-meta?path=/tiles')->assertJsonPath('noindex', false);
    }
}
