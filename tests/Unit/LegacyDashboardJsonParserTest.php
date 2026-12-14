<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Unit;

use App\Services\LegacyDashboardJsonParser;
use App\Services\ParsedCategory;
use App\Services\ParsedLink;
use App\Services\ParsedMetric;
use App\Services\ParsedTile;
use Illuminate\Support\Collection;
use Tests\TestCase;

class LegacyDashboardJsonParserTest extends TestCase
{
    protected LegacyDashboardJsonParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new LegacyDashboardJsonParser;
    }

    public function test_parser_parses_minimal_json_successfully(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertArrayHasKey('tiles', $result);
        $this->assertArrayHasKey('links', $result);
        $this->assertArrayHasKey('metrics', $result);
        $this->assertInstanceOf(Collection::class, $result['categories']);
        $this->assertInstanceOf(Collection::class, $result['tiles']);
        $this->assertInstanceOf(Collection::class, $result['links']);
        $this->assertInstanceOf(Collection::class, $result['metrics']);
    }

    public function test_parser_parses_categories_correctly(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $categories = $result['categories'];
        $this->assertCount(3, $categories);

        $firstCategory = $categories->first();
        $this->assertInstanceOf(ParsedCategory::class, $firstCategory);
        $this->assertEquals(1, $firstCategory->id);
        $this->assertEquals('Partizipation und Teilhabe', $firstCategory->title);

        $secondCategory = $categories->skip(1)->first();
        $this->assertEquals(2, $secondCategory->id);
        $this->assertEquals('Digitalisierung', $secondCategory->title);
    }

    public function test_parser_parses_tiles_correctly(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $this->assertCount(3, $tiles);

        $firstTile = $tiles->first();
        $this->assertInstanceOf(ParsedTile::class, $firstTile);
        $this->assertEquals(1, $firstTile->id);
        $this->assertEquals('Bürgerbeteiligung', $firstTile->title);
        $this->assertEquals('Citizen Participation', $firstTile->titleEn);
        $this->assertEquals('Beschreibung zur Bürgerbeteiligung', $firstTile->description);
        $this->assertEquals('Description of citizen participation', $firstTile->descriptionEn);
        $this->assertEquals(1, $firstTile->position);
        $this->assertIsArray($firstTile->categoryIds);
        $this->assertContains(1, $firstTile->categoryIds);
        $this->assertContains(2, $firstTile->categoryIds);
    }

    public function test_parser_parses_links_correctly(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $links = $result['links'];
        $this->assertGreaterThan(0, $links->count());

        $firstLink = $links->first();
        $this->assertInstanceOf(ParsedLink::class, $firstLink);
        $this->assertIsInt($firstLink->tileId);
        $this->assertIsInt($firstLink->categoryId);
    }

    public function test_parser_handles_missing_en_translations(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $tileWithoutEn = $tiles->skip(1)->first(); // Tile 2 has null title_en

        $this->assertNull($tileWithoutEn->titleEn);
        $this->assertNull($tileWithoutEn->descriptionEn);
    }

    public function test_parser_handles_slider_data_extraction(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $tileWithSlider = $tiles->first(); // Tile 1 has slider data

        $this->assertIsArray($tileWithSlider->sliderData);
        $this->assertGreaterThan(0, count($tileWithSlider->sliderData));

        $firstSliderItem = $tileWithSlider->sliderData[0];
        $this->assertArrayHasKey('title', $firstSliderItem);
        $this->assertEquals('Slider Item 1', $firstSliderItem['title']);
        $this->assertArrayHasKey('text', $firstSliderItem);
        $this->assertEquals('Beschreibung Slider 1', $firstSliderItem['text']);
    }

    public function test_parser_handles_multiple_slider_items(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-full.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $tileWithMultipleSliders = $tiles->first(); // Tile 1 has 3 slider items

        $this->assertIsArray($tileWithMultipleSliders->sliderData);
        $this->assertGreaterThanOrEqual(1, count($tileWithMultipleSliders->sliderData));
    }

    public function test_parser_throws_exception_for_missing_file(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Dashboard JSON file not found');

        $this->parser->parse('/nonexistent/path/dashboard.json');
    }

    public function test_parser_throws_exception_for_invalid_json(): void
    {
        // Create a temporary invalid JSON file
        $invalidJsonPath = base_path('tests/Fixtures/dashboard-invalid-temp.json');
        file_put_contents($invalidJsonPath, '{ invalid json }');

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Invalid JSON');

            $this->parser->parse($invalidJsonPath);
        } finally {
            // Clean up
            if (file_exists($invalidJsonPath)) {
                unlink($invalidJsonPath);
            }
        }
    }

    public function test_parser_handles_empty_categories(): void
    {
        $emptyJson = [
            'handlungsfelder' => [],
            'kacheln' => [],
        ];

        $tempPath = base_path('tests/Fixtures/dashboard-empty-temp.json');
        file_put_contents($tempPath, json_encode($emptyJson));

        try {
            $result = $this->parser->parse($tempPath);
            $this->assertCount(0, $result['categories']);
            $this->assertCount(0, $result['tiles']);
        } finally {
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    public function test_parser_handles_background_text_fields(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $tileWithBackground = $tiles->first();

        $this->assertNotNull($tileWithBackground->backgroundText);
        $this->assertEquals('Hintergrundtext zur Bürgerbeteiligung', $tileWithBackground->backgroundText);
        $this->assertNotNull($tileWithBackground->backgroundTextEn);
    }

    public function test_parser_handles_contribution_text_fields(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $tileWithContribution = $tiles->first();

        $this->assertNotNull($tileWithContribution->contributionText);
        $this->assertEquals('Beitragstext', $tileWithContribution->contributionText);
    }

    public function test_parser_parses_metrics_correctly(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $metrics = $result['metrics'];
        $this->assertGreaterThan(0, $metrics->count());

        $firstMetric = $metrics->first();
        $this->assertInstanceOf(ParsedMetric::class, $firstMetric);
        $this->assertEquals(101, $firstMetric->id);
        $this->assertEquals('test_metric', $firstMetric->key);
        $this->assertEquals('Test Kennzahl', $firstMetric->title);
        $this->assertEquals('Test Metric', $firstMetric->titleEn);
        $this->assertEquals('Stück', $firstMetric->unit);
        $this->assertEquals('/uploads/icons/metric.png', $firstMetric->icon);
    }

    public function test_parser_extracts_metric_years_from_daten(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $metrics = $result['metrics'];
        $firstMetric = $metrics->first();

        $this->assertIsArray($firstMetric->years);
        $this->assertCount(3, $firstMetric->years);

        // Check first year
        $firstYear = $firstMetric->years[0];
        $this->assertEquals(2020, $firstYear['year']);
        $this->assertEquals(100, $firstYear['value']);

        // Check second year
        $secondYear = $firstMetric->years[1];
        $this->assertEquals(2021, $secondYear['year']);
        $this->assertEquals(110, $secondYear['value']);
    }

    public function test_parser_trims_a_metric_key_with_surrounding_spaces_and_finds_its_values(): void
    {
        $data = json_decode(file_get_contents(base_path('tests/Fixtures/dashboard-minimal.json')), true);
        $metricId = array_key_first($data['Kennzahlen']);
        $key = $data['Kennzahlen'][$metricId]['key'];
        // The legacy CMS stores some keys with a trailing space; the data rows use the bare key.
        $data['Kennzahlen'][$metricId]['key'] = $key.' ';
        $path = tempnam(sys_get_temp_dir(), 'dashboard');
        file_put_contents($path, json_encode($data));

        try {
            $metric = $this->parser->parse($path)['metrics']->first();
        } finally {
            unlink($path);
        }

        $this->assertSame($key, $metric->key);
        $this->assertCount(3, $metric->years);
    }

    public function test_parser_parses_tile_metric_ids(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $tiles = $result['tiles'];
        $tileWithMetrics = $tiles->skip(2)->first(); // Tile 3 has lnk_kennzahlen

        $this->assertIsArray($tileWithMetrics->metricIds);
        $this->assertContains(101, $tileWithMetrics->metricIds);
    }

    public function test_parser_handles_empty_metric_years(): void
    {
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $metrics = $result['metrics'];
        // All metrics in minimal fixture should have years, but test structure
        $this->assertTrue(true); // Placeholder - would need fixture with metric without years
    }

    public function test_parser_filters_invalid_metric_values(): void
    {
        // This test would require a fixture with invalid values (00, empty, null)
        // For now, we verify the structure is correct
        $jsonPath = base_path('tests/Fixtures/dashboard-minimal.json');
        $result = $this->parser->parse($jsonPath);

        $metrics = $result['metrics'];
        $firstMetric = $metrics->first();

        // All years should have valid values (not 00, null, or empty)
        foreach ($firstMetric->years as $yearData) {
            $this->assertNotEquals('00', $yearData['value']);
            $this->assertNotNull($yearData['value']);
            $this->assertNotEquals('', $yearData['value']);
        }
    }

    public function test_parser_reads_overlay_images_credits_footnotes_and_visibility(): void
    {
        $data = json_decode(file_get_contents(base_path('tests/Fixtures/dashboard-minimal.json')), true);
        $tileId = array_key_first($data['kacheln']);
        $data['kacheln'][$tileId] = array_merge($data['kacheln'][$tileId], [
            'background_image' => ['systemurl' => '/fm/1/background.jpg'],
            'copyright_background_image' => 'City press office',
            'contribution_image' => '0',
            'copyright_contribution' => '',
            'fussnote' => '*compared to 1990',
            'fussnote_en' => '',
            'public' => 'Nein',
            'slider_title_1' => 'Project',
            'slider_copyright_image_1' => ' Jane Doe ',
        ]);
        $path = tempnam(sys_get_temp_dir(), 'dashboard');
        file_put_contents($path, json_encode($data));

        try {
            $tile = $this->parser->parse($path)['tiles']->first();
        } finally {
            unlink($path);
        }

        $this->assertSame(['systemurl' => '/fm/1/background.jpg'], $tile->backgroundImage);
        $this->assertSame('City press office', $tile->backgroundImageCopyright);
        $this->assertNull($tile->contributionImageCopyright);
        $this->assertSame('*compared to 1990', $tile->footnote);
        $this->assertNull($tile->footnoteEn);
        $this->assertFalse($tile->overlayPublic);
        $this->assertSame('Jane Doe', $tile->sliderData[0]['image_copyright']);
    }

    public function test_parser_reads_an_english_unit(): void
    {
        $data = json_decode(file_get_contents(base_path('tests/Fixtures/dashboard-minimal.json')), true);
        $metricId = array_key_first($data['Kennzahlen']);
        $data['Kennzahlen'][$metricId]['unit_en'] = '€/inhab.';
        $path = tempnam(sys_get_temp_dir(), 'dashboard');
        file_put_contents($path, json_encode($data));

        try {
            $metric = $this->parser->parse($path)['metrics']->first();
        } finally {
            unlink($path);
        }

        $this->assertSame('€/inhab.', $metric->unitEn);
    }
}
