<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Console;

use App\Models\Tenant;
use App\Models\Tile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TilesMapLegacyIdsCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $export;

    protected function setUp(): void
    {
        parent::setUp();

        $this->export = tempnam(sys_get_temp_dir(), 'export');
        file_put_contents($this->export, json_encode(['kacheln' => [
            '542673' => ['id' => 542673, 'title' => 'Wohnbauoffensive'],
            '542672' => ['id' => 542672, 'title' => 'Parlamentarische Demokratie '],
            '542999' => ['id' => 542999, 'title' => 'Gibt es nicht mehr'],
        ]]));
    }

    protected function tearDown(): void
    {
        @unlink($this->export);

        parent::tearDown();
    }

    private function tile(string $title, Tenant $tenant, array $attributes = []): Tile
    {
        return Tile::create($attributes + ['title' => ['de' => $title], 'tenant_id' => $tenant->id]);
    }

    public function test_maps_legacy_ids_by_german_title_within_the_dashboard_only(): void
    {
        $tenant = Tenant::create(['name' => 'Regensburg', 'slug' => 'regensburg']);
        $other = Tenant::create(['name' => 'Other City', 'slug' => 'other-city']);
        $housing = $this->tile('Wohnbauoffensive', $tenant, ['description' => ['de' => 'Seit dem Import bearbeitet']]);
        $democracy = $this->tile('Parlamentarische Demokratie', $tenant);
        $otherHousing = $this->tile('Wohnbauoffensive', $other);

        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'regensburg', '--path' => $this->export])
            ->expectsOutputToContain("No tile titled 'Gibt es nicht mehr' for legacy ID 542999.")
            ->expectsOutputToContain('2 tiles mapped.')
            ->assertSuccessful();

        $this->assertSame(542673, $housing->fresh()->legacy_id);
        $this->assertSame(542672, $democracy->fresh()->legacy_id);
        $this->assertNull($otherHousing->fresh()->legacy_id);
        $this->assertSame('Seit dem Import bearbeitet', $housing->fresh()->getTranslation('description', 'de'));
    }

    public function test_rerun_moves_an_id_to_another_tile_without_a_unique_clash(): void
    {
        $tenant = Tenant::create(['name' => 'Regensburg', 'slug' => 'regensburg']);
        $stale = $this->tile('Alter Titel', $tenant);
        $stale->legacy_id = 542673;
        $stale->save();
        $housing = $this->tile('Wohnbauoffensive', $tenant);

        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'regensburg', '--path' => $this->export])->assertSuccessful();

        $this->assertNull($stale->fresh()->legacy_id);
        $this->assertSame(542673, $housing->fresh()->legacy_id);
    }

    public function test_dry_run_saves_nothing(): void
    {
        $tenant = Tenant::create(['name' => 'Regensburg', 'slug' => 'regensburg']);
        $housing = $this->tile('Wohnbauoffensive', $tenant);

        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'regensburg', '--path' => $this->export, '--dry-run' => true])
            ->expectsOutputToContain('Dry run: 1 tiles would be mapped.')
            ->assertSuccessful();

        $this->assertNull($housing->fresh()->legacy_id);
    }

    public function test_unknown_dashboard_fails(): void
    {
        $this->artisan('tiles:map-legacy-ids', ['tenant' => 'nope', '--path' => $this->export])->assertFailed();
    }
}
