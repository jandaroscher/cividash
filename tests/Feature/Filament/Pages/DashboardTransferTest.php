<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Filament\Pages;

use App\Filament\Pages\DashboardTransfer;
use App\Models\Media;
use App\Models\Tenant;
use App\Models\Tile;
use App\Models\User;
use App\Services\Transfer\DashboardPackageExporter;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTransferTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->tenant = Tenant::create(['name' => 'Demo City', 'slug' => 'demo-city']);
        $this->actingAs(User::factory()->admin()->create());
        Filament::setTenant($this->tenant);
        app()->setLocale('de');
    }

    protected function tearDown(): void
    {
        Filament::setTenant(null);
        parent::tearDown();
    }

    public function test_an_admin_downloads_the_dashboard_as_a_package(): void
    {
        Livewire::test(DashboardTransfer::class)
            ->assertActionHasUrl('export', route('filament.admin.dashboard-transfer.package', ['tenant' => $this->tenant]));

        $response = $this->get(route('filament.admin.dashboard-transfer.package', ['tenant' => $this->tenant]));

        $response->assertOk()->assertDownload('demo-city-'.now()->format('Y-m-d').'.zip');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $this->assertNotFalse($zip->locateName('manifest.json'));
    }

    public function test_an_uploaded_package_is_checked_in_a_dry_run_and_then_imported(): void
    {
        $source = Tenant::where('slug', 'default')->firstOrFail();
        Tile::factory()->forTenant($source)->create(['title' => ['de' => 'Mobilität'], 'slug' => ['de' => 'mobilitaet']]);
        $package = app(DashboardPackageExporter::class)->export($source);
        $upload = UploadedFile::fake()->createWithContent('default.zip', file_get_contents($package));

        $page = Livewire::test(DashboardTransfer::class)
            ->set('data.file', $upload)
            ->call('dryRun')
            ->assertSee('Probelauf')
            ->assertSee('tiles');
        $this->assertSame(0, Tile::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count());

        $page->call('commitImport');
        $this->assertSame(1, Tile::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count());
    }

    public function test_a_file_that_is_not_a_package_is_reported_and_changes_nothing(): void
    {
        Livewire::test(DashboardTransfer::class)
            ->set('data.file', UploadedFile::fake()->createWithContent('theme.zip', 'not a zip'))
            ->call('dryRun')
            ->assertSee('kein Dashboard-Paket');
    }

    public function test_a_failed_export_tells_the_admin_why(): void
    {
        $media = new Media;
        $media->forceFill(['tenant_id' => $this->tenant->id, 'disk' => 'public', 'directory' => 'media/'.$this->tenant->id, 'visibility' => 'public',
            'name' => 'gone', 'path' => 'media/'.$this->tenant->id.'/gone.png', 'ext' => 'png', 'type' => 'image/png', 'size' => 1])->saveQuietly();

        $this->get(route('filament.admin.dashboard-transfer.package', ['tenant' => $this->tenant]))
            ->assertRedirect(DashboardTransfer::getUrl(tenant: $this->tenant));
        Notification::assertNotified(__('filament.pages.dashboard_transfer.notifications.export_failed'));
    }

    public function test_editors_without_admin_rights_cannot_open_the_page(): void
    {
        $editor = User::factory()->create();
        $editor->tenants()->attach($this->tenant->id);
        $this->actingAs($editor);

        $this->assertFalse(DashboardTransfer::canAccess());
        $this->get(route('filament.admin.dashboard-transfer.package', ['tenant' => $this->tenant]))->assertForbidden();
    }
}
