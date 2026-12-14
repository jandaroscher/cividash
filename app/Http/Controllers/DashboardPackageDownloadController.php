<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Filament\Pages\DashboardTransfer;
use App\Models\Tenant;
use App\Services\Transfer\DashboardPackageExporter;
use Filament\Facades\Filament;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Downloads the package of the current dashboard, see DashboardTransfer. */
class DashboardPackageDownloadController extends Controller
{
    public function __invoke(DashboardPackageExporter $exporter): BinaryFileResponse
    {
        abort_unless(DashboardTransfer::canAccess(), 403);

        /** @var Tenant $tenant */
        $tenant = Filament::getTenant();
        $path = $exporter->export($tenant);

        return response()->download($path, $tenant->slug.'-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }
}
