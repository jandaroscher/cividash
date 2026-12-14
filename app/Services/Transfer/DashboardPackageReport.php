<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Services\Transfer;

/** Outcome of loading a dashboard package: rows deleted and created per table, problems found. */
final class DashboardPackageReport
{
    /**
     * @param  array<string, array{deleted: int, created: int}>  $counts
     * @param  list<string>  $errors  Problems that stopped the import; nothing was written.
     * @param  list<string>  $warnings  Problems the import worked around.
     */
    public function __construct(
        public array $counts = [],
        public array $errors = [],
        public array $warnings = [],
    ) {}
}
