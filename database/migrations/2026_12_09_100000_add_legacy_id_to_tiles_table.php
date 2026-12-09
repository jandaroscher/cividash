<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiles', function (Blueprint $table) {
            // Tile ID on a replaced legacy dashboard, so its embed links (/embed/{id}) keep working
            $table->unsignedBigInteger('legacy_id')->nullable();
            $table->unique(['tenant_id', 'legacy_id']);
        });
    }

    public function down(): void
    {
        Schema::table('tiles', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'legacy_id']);
            $table->dropColumn('legacy_id');
        });
    }
};
