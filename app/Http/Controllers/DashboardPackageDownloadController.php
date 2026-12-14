<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Http\Controllers;

use App\Filament\Pages\DashboardTransfer;
use App\Models\Tenant;
use App\Services\Transfer\DashboardPackageExporter;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Downloads the package of the current dashboard, see DashboardTransfer. */
class DashboardPackageDownloadController extends Controller
{
    public function __invoke(DashboardPackageExporter $exporter): BinaryFileResponse|RedirectResponse
    {
        abort_unless(DashboardTransfer::canAccess(), 403);

        /** @var Tenant $tenant */
        $tenant = Filament::getTenant();
        try {
            $path = $exporter->export($tenant);
        } catch (Throwable $e) {
            report($e);
            // The exporter's own messages name the problem, e.g. a missing file; database errors stay in the log.
            $own = $e instanceof RuntimeException && ! $e instanceof QueryException;
            Notification::make()->title(__('filament.pages.dashboard_transfer.notifications.export_failed'))->body($own ? $e->getMessage() : null)->danger()->send();

            return redirect(DashboardTransfer::getUrl(tenant: $tenant));
        }

        return response()->download($path, $tenant->slug.'-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }
}
