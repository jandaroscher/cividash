<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Unit;

use App\Models\Tenant;
use App\Models\Tile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TileSlugGenerationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::where('slug', 'default')->first();
    }

    public function test_saving_tile_generates_slug_from_title(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Mein Test Tile', 'en' => 'My Test Tile'],
            'slug' => ['de' => '', 'en' => ''],
        ]);

        $tile->refresh();

        $this->assertEquals('mein-test-tile', $tile->getTranslation('slug', 'de'));
        $this->assertEquals('my-test-tile', $tile->getTranslation('slug', 'en'));
    }

    public function test_existing_slugs_are_preserved(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Neuer Titel', 'en' => 'New Title'],
            'slug' => ['de' => 'existing-de-slug', 'en' => 'existing-en-slug'],
        ]);

        $tile->refresh();

        $this->assertEquals('existing-de-slug', $tile->getTranslation('slug', 'de'));
        $this->assertEquals('existing-en-slug', $tile->getTranslation('slug', 'en'));
    }

    public function test_slug_generated_for_both_locales(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Umwelt und Klima', 'en' => 'Environment and Climate'],
            'slug' => [],
        ]);

        $tile->refresh();

        $deSlugs = $tile->getTranslation('slug', 'de');
        $enSlugs = $tile->getTranslation('slug', 'en');

        $this->assertNotEmpty($deSlugs);
        $this->assertNotEmpty($enSlugs);
        $this->assertEquals(Str::slug('Umwelt und Klima'), $deSlugs);
        $this->assertEquals(Str::slug('Environment and Climate'), $enSlugs);
    }

    public function test_slug_falls_back_to_de_title_when_locale_title_missing(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Nur Deutsch'],
            'slug' => [],
        ]);

        $tile->refresh();

        // DE slug should be generated from DE title
        $this->assertEquals('nur-deutsch', $tile->getTranslation('slug', 'de'));

        // EN slug should fall back to DE title since EN title is missing
        $enSlug = $tile->getTranslation('slug', 'en');
        $this->assertEquals('nur-deutsch', $enSlug);
    }

    public function test_partial_slugs_are_filled_from_titles(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Deutsche Kachel', 'en' => 'English Tile'],
            'slug' => ['de' => 'existing-slug', 'en' => ''],
        ]);

        $tile->refresh();

        // DE slug should be preserved
        $this->assertEquals('existing-slug', $tile->getTranslation('slug', 'de'));
        // EN slug should be generated from EN title
        $this->assertEquals('english-tile', $tile->getTranslation('slug', 'en'));
    }

    public function test_slug_generation_on_update(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Original', 'en' => 'Original'],
            'slug' => ['de' => 'original', 'en' => 'original'],
        ]);

        // Clear the EN slug and save again
        $tile->slug = ['de' => 'original', 'en' => ''];
        $tile->save();
        $tile->refresh();

        // DE slug should be preserved, EN slug should be regenerated from title
        $this->assertEquals('original', $tile->getTranslation('slug', 'de'));
        $this->assertEquals('original', $tile->getTranslation('slug', 'en'));
    }

    public function test_a_slash_in_a_slug_becomes_a_hyphen(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => 'Rad/Fuß', 'en' => 'Bike/Foot'],
            'slug' => ['de' => 'rad/fuß', 'en' => '/bike/'],
        ]);

        $tile->refresh();

        $this->assertSame('rad-fuß', $tile->getTranslation('slug', 'de'));
        $this->assertSame('bike', $tile->getTranslation('slug', 'en'));
    }

    public function test_tiles_with_the_same_title_get_distinct_slugs(): void
    {
        $first = Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Strom', 'en' => 'Power'], 'slug' => []]);
        $second = Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Strom', 'en' => 'Power'], 'slug' => []]);
        $third = Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Wasser', 'en' => 'Water'], 'slug' => ['de' => 'strom', 'en' => 'water']]);

        $this->assertSame('strom', $first->refresh()->getTranslation('slug', 'de'));
        $this->assertSame('strom-2', $second->refresh()->getTranslation('slug', 'de'));
        $this->assertSame('power-2', $second->getTranslation('slug', 'en'));
        $this->assertSame('strom-3', $third->refresh()->getTranslation('slug', 'de'));
    }

    public function test_a_tile_keeps_its_slug_when_saved_again(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Strom', 'en' => 'Power'], 'slug' => []]);

        $tile->update(['title' => ['de' => 'Strom neu', 'en' => 'Power']]);

        $this->assertSame('strom', $tile->refresh()->getTranslation('slug', 'de'));
    }

    public function test_another_tenant_may_use_the_same_slug(): void
    {
        $other = Tenant::create(['name' => 'Andere Stadt', 'slug' => 'andere-stadt']);
        Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Strom', 'en' => 'Power'], 'slug' => []]);
        $tile = Tile::factory()->forTenant($other)->create(['title' => ['de' => 'Strom', 'en' => 'Power'], 'slug' => []]);

        $this->assertSame('strom', Tile::withoutGlobalScope('tenant')->find($tile->id)->getTranslation('slug', 'de'));
    }

    public function test_tiles_that_already_share_a_slug_keep_it_when_saved(): void
    {
        $older = Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Strom', 'en' => 'Power'], 'slug' => []]);
        $newer = Tile::factory()->forTenant($this->tenant)->create(['title' => ['de' => 'Wasser', 'en' => 'Water'], 'slug' => []]);
        DB::table('tiles')->where('id', $newer->id)->update(['slug' => json_encode(['de' => 'strom', 'en' => 'power'])]);

        $older->update(['is_public' => false]);
        $newer->refresh()->update(['is_public' => false]);

        $this->assertSame('strom', $older->refresh()->getTranslation('slug', 'de'));
        $this->assertSame('strom', $newer->refresh()->getTranslation('slug', 'de'));
    }

    public function test_a_slug_of_only_slashes_falls_back_to_the_title(): void
    {
        $tile = Tile::factory()->forTenant($this->tenant)->create([
            'title' => ['de' => '0', 'en' => '0'],
            'slug' => ['de' => '/', 'en' => '/'],
        ]);

        $this->assertSame('0', $tile->refresh()->getTranslation('slug', 'de'));
    }
}
