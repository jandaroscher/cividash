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

        if ($this->option('path') && $this->option('url')) {
            $this->error('Pass either --path or --url, not both.');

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

        try {
            $legacyTiles = $parser->parse($path)['tiles'];
        } catch (\RuntimeException|\TypeError $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        } finally {
            if ($url) {
                @unlink($path);
            }
        }

        // Filter by the given tenant, not by whatever tenant the console context resolves.
        $tilesByTitle = Tile::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->get()
            ->groupBy(fn (Tile $tile) => trim((string) $tile->getTranslation('title', 'de', false)));
        $legacyByTitle = $legacyTiles->groupBy(fn ($legacy) => trim($legacy->title));

        $mapping = [];
        foreach ($legacyTiles as $legacy) {
            $title = trim($legacy->title);
            $matches = $tilesByTitle->get($title, collect());

            // An ambiguous title would map silently to an arbitrary tile.
            if ($legacyByTitle->get($title)->count() > 1 || $matches->count() > 1) {
                $this->warn("Skipped legacy ID {$legacy->id}: title '{$title}' is not unique.");

                continue;
            }

            if ($matches->isEmpty()) {
                $this->warn("No tile titled '{$legacy->title}' for legacy ID {$legacy->id}.");

                continue;
            }

            $mapping[$legacy->id] = $matches->first();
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
            // Free the IDs first, so moving an ID to another tile does not hit the unique index.
            // Tiles without a match here keep the ID they have.
            Tile::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)
                ->whereIn('legacy_id', array_keys($mapping))->update(['legacy_id' => null]);

            foreach ($mapping as $legacyId => $tile) {
                Tile::withoutGlobalScope('tenant')->whereKey($tile->id)->update(['legacy_id' => $legacyId]);
            }
        });

        $this->info(count($mapping).' tiles mapped.');

        return Command::SUCCESS;
    }
}
