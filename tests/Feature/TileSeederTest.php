<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tenant;
use App\Models\Tile;
use App\Models\User;
use App\Services\ParsedTile;
use Database\Seeders\TileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TileSeederTest extends TestCase
{
    use RefreshDatabase;

    protected ?TileSeeder $seeder = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Create user and authenticate for Filament tenant context
        $user = User::factory()->create();
        $tenant = Tenant::where('slug', 'default')->first();
        if ($tenant) {
            $user->tenants()->sync([$tenant->id]);
            Filament::auth()->login($user);
            Filament::setTenant($tenant);
        }

        $this->seeder = new TileSeeder;
    }

    public function test_tile_seeder_creates_tiles(): void
    {
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: 'Test Tile EN',
                description: 'Description',
                descriptionEn: 'Description EN',
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $this->assertDatabaseCount('tiles', 1);
        $tile = Tile::whereTranslation('title', 'de', 'Test Tile')->first();
        $this->assertNotNull($tile);
        $this->assertEquals('Test Tile', $tile->getTranslation('title', 'de'));
        $this->assertEquals('Test Tile EN', $tile->getTranslation('title', 'en'));
        $this->assertSame(1, $tile->legacy_id);
    }

    public function test_renamed_tile_is_found_by_its_legacy_id(): void
    {
        $parsed = fn (string $title) => collect([new ParsedTile(
            id: 7, title: $title, titleEn: null, description: null, descriptionEn: null, position: 1,
            icon: null, backgroundText: null, backgroundTextEn: null, contributionText: null,
            contributionTextEn: null, sliderData: [], categoryIds: [], metricIds: [],
            handlungsdimension: null, sdgZielIds: [],
        )]);
        $this->seeder->run($parsed('Alter Titel'), []);
        Tile::where('legacy_id', 7)->first()->setTranslation('title', 'de', 'Neuer Titel')->save();

        $this->seeder->run($parsed('Alter Titel'), []);

        $this->assertDatabaseCount('tiles', 1);
        $this->assertSame(7, Tile::first()->legacy_id);
    }

    public function test_legacy_id_of_another_dashboard_is_left_alone(): void
    {
        $other = Tenant::firstOrCreate(['slug' => 'demo-city'], ['name' => 'Demo City']);
        $foreign = Tile::create(['title' => ['de' => 'Fremde Kachel'], 'tenant_id' => $other->id]);
        $sameTitle = Tile::create(['title' => ['de' => 'Eigene Kachel'], 'tenant_id' => $other->id]);
        $sameTitle->legacy_id = 8;
        $sameTitle->save();
        $foreign->legacy_id = 7;
        $foreign->save();

        $this->seeder->run(collect([new ParsedTile(
            id: 7, title: 'Eigene Kachel', titleEn: null, description: null, descriptionEn: null, position: 1,
            icon: null, backgroundText: null, backgroundTextEn: null, contributionText: null,
            contributionTextEn: null, sliderData: [], categoryIds: [], metricIds: [],
            handlungsdimension: null, sdgZielIds: [],
        )]), []);

        $this->assertSame('Fremde Kachel', Tile::withoutGlobalScope('tenant')->find($foreign->id)->getTranslation('title', 'de'));
        $this->assertSame(8, Tile::withoutGlobalScope('tenant')->find($sameTitle->id)->legacy_id);
        $this->assertSame(7, Tile::whereTranslation('title', 'de', 'Eigene Kachel')->first()->legacy_id);
    }

    public function test_tile_seeder_is_idempotent(): void
    {
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: null,
                description: 'Description',
                descriptionEn: null,
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];

        // First run
        $this->seeder->run($tiles, $categoryIdMap);
        $count1 = Tile::count();

        // Second run
        $this->seeder->run($tiles, $categoryIdMap);
        $count2 = Tile::count();

        $this->assertEquals($count1, $count2);
    }

    public function test_tile_seeder_handles_translatable_fields(): void
    {
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Deutscher Titel',
                titleEn: 'English Title',
                description: 'Deutsche Beschreibung',
                descriptionEn: 'English Description',
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $tile = Tile::whereTranslation('title', 'de', 'Deutscher Titel')->first();
        $this->assertNotNull($tile);

        // Title should be translatable
        $this->assertEquals('Deutscher Titel', $tile->getTranslation('title', 'de'));
        $this->assertEquals('English Title', $tile->getTranslation('title', 'en'));
        $this->assertEquals('Deutsche Beschreibung', $tile->getTranslation('description', 'de'));
        $this->assertEquals('English Description', $tile->getTranslation('description', 'en'));
    }

    public function test_tile_seeder_preserves_existing_en_translations(): void
    {
        // Create tile with EN translation
        $existing = Tile::create([
            'title' => ['de' => 'Test', 'en' => 'Existing EN'],
            'description' => ['de' => 'DE Desc', 'en' => 'Existing EN Desc'],
            'position' => 1,
        ]);

        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test',
                titleEn: null, // null should not overwrite existing
                description: 'DE Desc',
                descriptionEn: null, // null should not overwrite existing
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $existing->refresh();

        // EN translations should be preserved
        $this->assertEquals('Existing EN', $existing->getTranslation('title', 'en'));
        $this->assertEquals('Existing EN Desc', $existing->getTranslation('description', 'en'));
    }

    public function test_tile_seeder_attaches_categories(): void
    {
        // Create categories first
        $cat1 = Category::create(['slug' => ['de' => 'Cat 1', 'en' => null], 'position' => 0]);
        $cat2 = Category::create(['slug' => ['de' => 'Cat 2', 'en' => null], 'position' => 1]);

        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: null,
                description: null,
                descriptionEn: null,
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [1, 2], // Original category IDs from JSON
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [
            1 => $cat1->id, // Map original ID 1 to database ID
            2 => $cat2->id, // Map original ID 2 to database ID
        ];

        $this->seeder->run($tiles, $categoryIdMap);

        $tile = Tile::whereTranslation('title', 'de', 'Test Tile')->first();
        $this->assertCount(2, $tile->categories);
        $this->assertTrue($tile->categories->contains($cat1));
        $this->assertTrue($tile->categories->contains($cat2));
    }

    public function test_tile_seeder_transforms_background_blocks(): void
    {
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: null,
                description: null,
                descriptionEn: null,
                position: 1,
                icon: null,
                backgroundText: 'Background text content',
                backgroundTextEn: null,
                contributionText: 'Contribution text',
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $tile = Tile::whereTranslation('title', 'de', 'Test Tile')->first();
        $deBlocks = $tile->getTranslation('background_blocks', 'de');
        $this->assertNotNull($deBlocks);
        $this->assertIsArray($deBlocks);
        $this->assertGreaterThan(0, count($deBlocks));

        // Check that blocks have correct structure
        $firstBlock = $deBlocks[0];
        $this->assertArrayHasKey('type', $firstBlock);
        $this->assertArrayHasKey('data', $firstBlock);
    }

    public function test_tile_seeder_validates_block_types(): void
    {
        // This test verifies that block validation against registry works
        // The seeder should fallback to 'intro-text' if block type is invalid
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: null,
                description: null,
                descriptionEn: null,
                position: 1,
                icon: null,
                backgroundText: 'Background text',
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $tile = Tile::whereTranslation('title', 'de', 'Test Tile')->first();
        $deBlocks = $tile->getTranslation('background_blocks', 'de');
        $this->assertNotNull($deBlocks);

        // Block type should be valid (text-image or slider)
        $blockType = $deBlocks[0]['type'] ?? null;
        $this->assertNotNull($blockType);
        $this->assertContains($blockType, ['text-image', 'slider']);
    }

    public function test_tile_seeder_sets_source_hash_and_last_synced_at(): void
    {
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: null,
                description: null,
                descriptionEn: null,
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $tile = Tile::whereTranslation('title', 'de', 'Test Tile')->first();
        $this->assertNotNull($tile->source_hash);
        $this->assertNotNull($tile->last_synced_at);
        $this->assertEquals(64, strlen($tile->source_hash)); // SHA256 is 64 chars
    }

    public function test_tile_seeder_handles_slider_data(): void
    {
        $tiles = collect([
            new ParsedTile(
                id: 1,
                title: 'Test Tile',
                titleEn: null,
                description: null,
                descriptionEn: null,
                position: 1,
                icon: null,
                backgroundText: null,
                backgroundTextEn: null,
                contributionText: null,
                contributionTextEn: null,
                sliderData: [
                    [
                        'title' => 'Slider 1',
                        'text' => 'Text 1',
                        'image' => '/path/to/image1.jpg',
                        'link' => 'https://example.com/1',
                    ],
                    [
                        'title' => 'Slider 2',
                        'text' => 'Text 2',
                        'image' => '/path/to/image2.jpg',
                    ],
                ],
                categoryIds: [],
                metricIds: [],
                handlungsdimension: null,
                sdgZielIds: [],
            ),
        ]);

        $categoryIdMap = [];
        $handlungsdimensionIdMap = [];
        $sdgZielIdMap = [];

        $this->seeder->run($tiles, $categoryIdMap, $handlungsdimensionIdMap, $sdgZielIdMap);

        $tile = Tile::whereTranslation('title', 'de', 'Test Tile')->first();
        $deBlocks = $tile->getTranslation('background_blocks', 'de');
        $this->assertNotNull($deBlocks);

        // Find slider block
        $sliderBlock = collect($deBlocks)->firstWhere('type', 'slider');
        $this->assertNotNull($sliderBlock);
        $this->assertArrayHasKey('data', $sliderBlock);
        $this->assertArrayHasKey('items', $sliderBlock['data']);
        $this->assertCount(2, $sliderBlock['data']['items']);
    }

    private function overlayTile(array $overrides = []): ParsedTile
    {
        return new ParsedTile(...array_merge([
            'id' => 7,
            'title' => 'Climate',
            'titleEn' => 'Climate EN',
            'description' => null,
            'descriptionEn' => null,
            'position' => 1,
            'icon' => null,
            'backgroundText' => "First paragraph.\r\nSecond & last.\r\n",
            'backgroundTextEn' => 'Background EN',
            'contributionText' => 'You can help.',
            'contributionTextEn' => 'You can help EN.',
            'sliderData' => [],
            'categoryIds' => [],
            'metricIds' => [],
            'handlungsdimension' => null,
            'sdgZielIds' => [],
        ], $overrides));
    }

    public function test_overlay_blocks_carry_legacy_headings_paragraphs_images_and_credits(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('seeds/background/harbour.jpg', 'jpg');
        Storage::disk('public')->put('seeds/slider/harbour.jpg', 'jpg');

        $this->seeder->run(collect([$this->overlayTile([
            'backgroundImage' => ['systemurl' => '/fm/1/harbour.jpg'],
            'backgroundImageCopyright' => 'Press office',
            'contributionImageCopyright' => 'Credit without image',
            'sliderData' => [['title' => 'Project', 'text' => "One\nTwo", 'image' => '/fm/1/harbour.jpg', 'image_copyright' => 'Jane Doe']],
        ])]), []);

        $tile = Tile::where('legacy_id', 7)->first();
        [$background, $slider, $contribution] = $tile->getTranslation('background_blocks', 'de');

        $this->assertSame('Hintergrund', $background['data']['heading']);
        $this->assertSame('<p>First paragraph.</p><p>Second &amp; last.</p>', $background['data']['text']);
        $this->assertSame('seeds/background/harbour.jpg', $background['data']['image']);
        $this->assertSame('Press office', $background['data']['image_copyright']);
        $this->assertSame('<p>One</p><p>Two</p>', $slider['data']['items'][0]['description']);
        $this->assertSame('Jane Doe', $slider['data']['items'][0]['image_copyright']);
        $this->assertSame('Ihr Beitrag', $contribution['data']['heading']);
        $this->assertArrayNotHasKey('image_copyright', $contribution['data'], 'a credit without an image is dropped');

        [$backgroundEn, , $contributionEn] = $tile->getTranslation('background_blocks', 'en');
        $this->assertSame('About', $backgroundEn['data']['heading']);
        $this->assertSame('Your contribution', $contributionEn['data']['jump_mark_label']);
    }

    public function test_footnote_becomes_the_tile_hint_and_follows_a_changed_source(): void
    {
        $this->seeder->run(collect([$this->overlayTile(['footnote' => '*im Vergleich zu 1990', 'footnoteEn' => '*compared to 1990'])]), []);
        $tile = Tile::where('legacy_id', 7)->first();
        $this->assertSame('*im Vergleich zu 1990', $tile->getTranslation('hint', 'de'));
        $this->assertSame('*compared to 1990', $tile->getTranslation('hint', 'en'));

        $this->seeder->run(collect([$this->overlayTile(['footnote' => '*neu'])]), []);
        $tile->refresh();
        $this->assertSame('*neu', $tile->getTranslation('hint', 'de'));
        $this->assertSame('', $tile->getTranslation('hint', 'en', false));
    }

    public function test_a_tile_without_public_overlay_stays_on_the_dashboard_with_hidden_blocks(): void
    {
        $this->seeder->run(collect([$this->overlayTile(['overlayPublic' => false])]), []);

        $tile = Tile::where('legacy_id', 7)->first();
        $this->assertTrue($tile->is_public);
        foreach (['de', 'en'] as $locale) {
            foreach ($tile->getTranslation('background_blocks', $locale) as $block) {
                $this->assertFalse($block['data']['is_active']);
            }
        }
    }
}
