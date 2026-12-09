<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Console;

use App\Models\Tenant;
use App\Models\Tile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TilesMapLegacyIdsCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $export;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::firstOrCreate(['slug' => 'demo-city'], ['name' => 'Demo City']);
        $this->export = tempnam(sys_get_temp_dir(), 'export');
        $this->writeExport([
            '542673' => ['id' => 542673, 'title' => 'Wohnbauoffensive'],
            '542672' => ['id' => 542672, 'title' => 'Parlamentarische Demokratie '],
            '542999' => ['id' => 542999, 'title' => 'Gibt es nicht mehr'],
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->export);

        parent::tearDown();
    }

    private function writeExport(array $tiles): void
    {
        file_put_contents($this->export, json_encode(['kacheln' => $tiles]));
    }

    private function tile(string $title, ?Tenant $tenant = null, ?int $legacyId = null, array $attributes = []): Tile
    {
        $tile = Tile::create($attributes + ['title' => ['de' => $title], 'tenant_id' => ($tenant ?? $this->tenant)->id]);
        $tile->legacy_id = $legacyId;
        $tile->save();

        return $tile;
    }

    private function map(array $options = [])
    {
        return $this->artisan('tiles:map-legacy-ids', ['tenant' => 'demo-city', '--path' => $this->export] + $options);
    }

    public function test_maps_legacy_ids_by_german_title_within_the_dashboard_only(): void
    {
        $housing = $this->tile('Wohnbauoffensive', attributes: ['description' => ['de' => 'Seit dem Import bearbeitet']]);
        $democracy = $this->tile('Parlamentarische Demokratie');
        $otherHousing = $this->tile('Wohnbauoffensive', Tenant::where('slug', 'default')->firstOrFail());

        $this->map()
            ->expectsOutputToContain("No tile titled 'Gibt es nicht mehr' for legacy ID 542999.")
            ->expectsOutputToContain('2 tiles mapped.')
            ->assertSuccessful();

        $this->assertSame(542673, $housing->fresh()->legacy_id);
        $this->assertSame(542672, $democracy->fresh()->legacy_id);
        $this->assertNull($otherHousing->fresh()->legacy_id);
        $this->assertSame('Seit dem Import bearbeitet', $housing->fresh()->getTranslation('description', 'de'));
    }

    public function test_moves_an_id_to_another_tile_and_keeps_ids_of_unmatched_tiles(): void
    {
        $stale = $this->tile('Alter Titel', legacyId: 542673);
        $renamed = $this->tile('Umbenannt', legacyId: 542001);
        $housing = $this->tile('Wohnbauoffensive');

        $this->map()->assertSuccessful();

        $this->assertNull($stale->fresh()->legacy_id);
        $this->assertSame(542673, $housing->fresh()->legacy_id);
        $this->assertSame(542001, $renamed->fresh()->legacy_id);
    }

    public function test_skips_titles_that_are_not_unique(): void
    {
        $this->writeExport([
            '1' => ['id' => 1, 'title' => 'Doppelt im Export'],
            '2' => ['id' => 2, 'title' => 'Doppelt im Export'],
            '3' => ['id' => 3, 'title' => 'Doppelt im Dashboard'],
        ]);
        $inExport = $this->tile('Doppelt im Export');
        $first = $this->tile('Doppelt im Dashboard');
        $second = $this->tile('Doppelt im Dashboard');

        $this->map()
            ->expectsOutputToContain("Skipped legacy ID 2: title 'Doppelt im Export' is not unique.")
            ->expectsOutputToContain("Skipped legacy ID 3: title 'Doppelt im Dashboard' is not unique.")
            ->expectsOutputToContain('0 tiles mapped.')
            ->assertSuccessful();

        $this->assertNull($inExport->fresh()->legacy_id);
        $this->assertNull($first->fresh()->legacy_id);
        $this->assertNull($second->fresh()->legacy_id);
    }

    public function test_fetches_the_export_from_a_url(): void
    {
        Http::fake([
            'legacy.example.org/dashboard.json' => Http::response(file_get_contents($this->export)),
            'legacy.example.org/broken.json' => Http::response('{not json'),
        ]);
        $housing = $this->tile('Wohnbauoffensive');
        $tempFiles = fn () => count(glob(sys_get_temp_dir().'/legacy-dashboard*'));
        $before = $tempFiles();

        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'demo-city', '--url' => 'https://legacy.example.org/dashboard.json'])
            ->assertSuccessful();
        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'demo-city', '--url' => 'https://legacy.example.org/broken.json'])
            ->assertFailed();

        $this->assertSame(542673, $housing->fresh()->legacy_id);
        $this->assertSame($before, $tempFiles());
    }

    public function test_dry_run_saves_nothing(): void
    {
        $housing = $this->tile('Wohnbauoffensive');

        $this->map(['--dry-run' => true])
            ->expectsOutputToContain('Dry run: 1 tiles would be mapped.')
            ->assertSuccessful();

        $this->assertNull($housing->fresh()->legacy_id);
    }

    public function test_invalid_input_fails(): void
    {
        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'nope', '--path' => $this->export])->assertFailed();
        Http::preventStrayRequests();
        $this->map(['--url' => 'https://legacy.example.org/dashboard.json'])
            ->expectsOutputToContain('Pass either --path or --url, not both.')
            ->assertFailed();

        file_put_contents($this->export, '{not json');
        $this->map()->expectsOutputToContain('Invalid JSON')->assertFailed();

        file_put_contents($this->export, '{"kacheln": ["not a tile"]}');
        $this->map()->assertFailed();
    }
}
