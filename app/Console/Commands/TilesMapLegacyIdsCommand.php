<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\Tile;
use App\Services\LegacyDashboardJsonParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Stores the tile IDs of a legacy dashboard export on the matching tiles (same German
 * title), so embed links of the old site keep working. Changes nothing else, unlike
 * dashboard:seed, which would overwrite content edited since the import.
 *
 * Usage:
 *   php artisan tiles:map-legacy-ids stadt-regensburg --url=https://example.org/dashboard.json --dry-run
 */
class TilesMapLegacyIdsCommand extends Command
{
    protected $signature = 'tiles:map-legacy-ids
                            {tenant : Slug of the dashboard whose tiles get the legacy IDs}
                            {--path= : Path to the legacy dashboard.json}
                            {--url= : URL to fetch the legacy dashboard.json from}
                            {--dry-run : Show the mapping without saving it}';

    protected $description = 'Map tile IDs of a legacy dashboard export to tiles, for its old embed links';

    public function handle(LegacyDashboardJsonParser $parser): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();

        if (! $tenant) {
            $this->error("Dashboard '{$this->argument('tenant')}' not found.");

            return Command::FAILURE;
        }

        $path = $this->option('path');

        if ($url = $this->option('url')) {
            $response = Http::timeout(30)->get($url);

            if ($response->failed()) {
                $this->error("Failed to fetch {$url} (HTTP {$response->status()})");

                return Command::FAILURE;
            }

            $path = tempnam(sys_get_temp_dir(), 'legacy-dashboard');
            file_put_contents($path, $response->body());
        }

        if (! $path) {
            $this->error('Pass --path or --url.');

            return Command::FAILURE;
        }

        // Filter by the given tenant, not by whatever tenant the console context resolves.
        $tiles = Tile::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->get()
            ->keyBy(fn (Tile $tile) => trim((string) $tile->getTranslation('title', 'de', false)));

        $mapping = [];
        foreach ($parser->parse($path)['tiles'] as $legacy) {
            $tile = $tiles->get(trim($legacy->title));

            if (! $tile) {
                $this->warn("No tile titled '{$legacy->title}' for legacy ID {$legacy->id}.");

                continue;
            }

            $mapping[$legacy->id] = $tile;
        }

        $this->table(
            ['Legacy ID', 'Tile ID', 'Title'],
            collect($mapping)->map(fn (Tile $tile, int $legacyId) => [$legacyId, $tile->id, $tile->getTranslation('title', 'de')])->values(),
        );

        if ($this->option('dry-run')) {
            $this->info('Dry run: '.count($mapping).' tiles would be mapped.');

            return Command::SUCCESS;
        }

        DB::transaction(function () use ($tenant, $mapping) {
            // The export is the whole mapping; clearing first also avoids unique clashes when IDs move.
            Tile::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->update(['legacy_id' => null]);

            foreach ($mapping as $legacyId => $tile) {
                Tile::withoutGlobalScope('tenant')->whereKey($tile->id)->update(['legacy_id' => $legacyId]);
            }
        });

        $this->info(count($mapping).' tiles mapped.');

        return Command::SUCCESS;
    }
}
