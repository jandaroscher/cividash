<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Embed;

use App\Models\Tenant;
use App\Models\Tile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyTileEmbedTest extends TestCase
{
    use RefreshDatabase;

    private function legacyTile(int $legacyId, array $attributes = []): Tile
    {
        $tile = Tile::create($attributes + [
            'title' => ['de' => 'Wohnbauoffensive', 'en' => 'Housing initiative'],
            'slug' => ['de' => 'wohnbauoffensive', 'en' => 'housing-initiative'],
            'is_public' => true,
        ]);
        $tile->legacy_id = $legacyId;
        $tile->save();

        return $tile;
    }

    public function test_german_legacy_embed_link_redirects_permanently_to_the_tile_embed(): void
    {
        $this->legacyTile(542673);

        $this->get('/embed/542673')
            ->assertStatus(301)
            ->assertRedirect('/embed/tiles/wohnbauoffensive')
            ->assertHeader('Cache-Control', 'max-age=86400, public');
    }

    public function test_english_legacy_embed_link_redirects_to_the_english_tile_embed(): void
    {
        $this->legacyTile(542673);

        $this->get('/en/embed/542673')
            ->assertStatus(301)
            ->assertRedirect('/en/embed/tiles/housing-initiative');
    }

    public function test_overlong_id_is_not_found(): void
    {
        $this->get('/embed/99999999999999999999')->assertNotFound();
    }

    public function test_unknown_legacy_id_is_not_found(): void
    {
        $this->legacyTile(542673);

        $this->get('/embed/1')->assertNotFound();
        $this->get('/en/embed/1')->assertNotFound();
    }

    public function test_hidden_tile_is_not_found(): void
    {
        $this->legacyTile(542673, ['is_public' => false]);

        $this->get('/embed/542673')->assertNotFound();
    }

    public function test_legacy_id_of_another_dashboard_is_not_found(): void
    {
        $other = Tenant::firstOrCreate(['slug' => 'demo-city'], ['name' => 'Demo City']);
        $other->update(['domain' => 'demo-city.test']);
        $this->legacyTile(542673, ['tenant_id' => $other->id]);

        $this->get('/embed/542673')->assertNotFound();
        $this->get('http://demo-city.test/embed/542673')->assertRedirect('http://demo-city.test/embed/tiles/wohnbauoffensive');
    }

    public function test_current_embed_route_still_reaches_the_spa(): void
    {
        $this->legacyTile(542673);

        $this->get('/embed/tiles/wohnbauoffensive')->assertOk();
        $this->get('/en/embed/tiles/housing-initiative')->assertOk();
    }
}
