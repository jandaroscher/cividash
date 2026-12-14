<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Transfer\DashboardPackageImporter;
use Illuminate\Console\Command;
use Throwable;

/**
 * Replaces the content of a dashboard with a package from dashboard:export.
 *
 * Usage:
 *   php artisan dashboard:import demo-city /tmp/demo-city.zip --dry-run
 *   php artisan dashboard:import demo-city /tmp/demo-city.zip --force
 */
class DashboardImportCommand extends Command
{
    protected $signature = 'dashboard:import
                            {tenant : Slug of the dashboard whose content is replaced}
                            {file : Path of the package from dashboard:export}
                            {--dry-run : Check the package and show the changes without saving them}
                            {--force : Skip the confirmation}';

    protected $description = 'Replace the content of a dashboard with a package from dashboard:export';

    public function handle(DashboardPackageImporter $importer): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();
        if (! $tenant) {
            $this->error("Dashboard '{$this->argument('tenant')}' not found.");

            return Command::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! $this->option('force')
            && ! $this->confirm("The content of dashboard '{$tenant->slug}' will be replaced completely. Continue?")) {
            $this->info('Aborted.');

            // Without a terminal nobody declined: a script that forgot --force must not see success.
            return $this->input->isInteractive() ? Command::SUCCESS : Command::FAILURE;
        }

        try {
            $report = $importer->import($tenant, (string) $this->argument('file'), $dryRun);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        }

        $this->table(['Table', 'Removed', 'Created'], collect($report->counts)
            ->map(fn ($c, $table) => [$table, $c['deleted'], $c['created']])->values()->all());
        foreach ($report->warnings as $warning) {
            $this->warn($warning);
        }
        foreach ($report->errors as $error) {
            $this->error($error);
        }
        if ($report->errors !== []) {
            $this->error('Nothing was changed.');

            return Command::FAILURE;
        }

        $this->info($dryRun ? 'Dry run: nothing was changed.' : "Dashboard '{$tenant->slug}' replaced.");

        return Command::SUCCESS;
    }
}
