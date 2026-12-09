<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Filament\Media\ListMedia;
use App\Models\Media;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Media\MediaLibrary;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** How the library lists, sorts, searches, links and names its files. */
class MediaListTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant']);
        $this->actingAs(User::factory()->admin()->create());
        Filament::setTenant($this->tenant);
        // Livewire tests skip the panel middleware that applies the tenant scope.
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::getPanel('admin')->bootTenancy();
    }

    protected function tearDown(): void
    {
        Filament::setTenant(null);
        parent::tearDown();
    }

    private function media(string $path, array $title = []): Media
    {
        Storage::disk('public')->put($path, 'content');
        $media = app(MediaLibrary::class)->adopt($path, $this->tenant->id);
        $media->setTranslations('title', $title)->saveQuietly();

        return $media;
    }

    public function test_the_list_layout_names_every_file_by_its_title_or_else_its_file_name(): void
    {
        config(['curator.resource.default_layout' => 'list']);
        $titled = $this->media('uploads/annual-report.pdf', ['de' => 'Jahresbericht 2025']);
        $untitled = $this->media('uploads/minutes.pdf');

        Livewire::test(ListMedia::class)
            ->assertSet('layoutView', 'list')
            ->assertTableColumnStateSet('name', 'Jahresbericht 2025', $titled)
            ->assertTableColumnStateSet('name', $untitled->name.'.pdf', $untitled)
            ->assertSeeText('Jahresbericht 2025');
    }

    public function test_the_library_offers_no_filters_in_either_layout(): void
    {
        foreach (['grid', 'list'] as $layout) {
            config(['curator.resource.default_layout' => $layout]);
            $library = Livewire::test(ListMedia::class);

            $this->assertFalse($library->instance()->getTable()->isFilterable(), $layout);
            $library->assertDontSeeHtml('openFilters');
        }
    }
}
