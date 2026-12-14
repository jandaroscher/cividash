<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Transfer\DashboardPackageExporter;
use Illuminate\Console\Command;

/**
 * Writes the whole content of a dashboard into a package for dashboard:import.
 *
 * Usage:
 *   php artisan dashboard:export demo-city --output=/tmp/demo-city.zip
 */
class DashboardExportCommand extends Command
{
    protected $signature = 'dashboard:export
                            {tenant : Slug of the dashboard to export}
                            {--output= : Path of the package file (default: storage/app/exports/<slug>-<date>.zip)}';

    protected $description = 'Export the content of a dashboard as a package for another dashboard or installation';

    public function handle(DashboardPackageExporter $exporter): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();
        if (! $tenant) {
            $this->error("Dashboard '{$this->argument('tenant')}' not found.");

            return Command::FAILURE;
        }

        $output = $this->option('output') ?: storage_path('app/exports/'.$tenant->slug.'-'.now()->format('Y-m-d-His').'.zip');
        if (! is_dir(dirname($output))) {
            mkdir(dirname($output), 0755, true);
        }

        $exporter->export($tenant, $output);
        $this->info("Package written to {$output} (".number_format(filesize($output) / 1048576, 1).' MB).');

        return Command::SUCCESS;
    }
}
