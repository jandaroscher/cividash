<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Filament\Pages;

use App\Filament\Pages\DataImport;
use App\Models\ImportRun;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DataImportTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant']);
        $this->user = User::factory()->admin()->create();
        $this->actingAs($this->user);
        Filament::setTenant($this->tenant);
        app()->setLocale('de');
    }

    protected function tearDown(): void
    {
        Filament::setTenant(null);
        parent::tearDown();
    }

    public function test_empty_import_history_is_labelled_in_german(): void
    {
        Livewire::test(DataImport::class)
            ->assertSee('Keine Import-Läufe')
            ->assertDontSee('import runs');
    }

    public function test_import_history_shows_translated_mode_and_status(): void
    {
        ImportRun::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'mode' => 'dry_run',
            'format' => 'json',
            'filename' => 'bundle.json',
            'byte_size' => 10,
            'status' => 'failed',
            'error_count' => 1,
            'warning_count' => 0,
            'duration_ms' => 5,
        ]);

        Livewire::test(DataImport::class)
            ->assertSee('Dry-Run')
            ->assertSee('Fehlgeschlagen')
            ->assertDontSee('dry_run')
            ->assertDontSee('failed');
    }
}
