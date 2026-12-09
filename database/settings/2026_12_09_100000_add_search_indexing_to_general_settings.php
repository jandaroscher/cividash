<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Search engines stay locked out until an admin opens a dashboard on purpose.
     */
    public function up(): void
    {
        $this->migrator->add('general.search_indexing', false);
    }

    /**
     * The migrator only deletes global rows, so drop every tenant's value directly.
     */
    public function down(): void
    {
        DB::table('settings')->where('group', 'general')->where('name', 'search_indexing')->delete();
    }
};
