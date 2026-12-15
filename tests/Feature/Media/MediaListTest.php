<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Filament\Media\CreateMedia;
use App\Filament\Media\ListMedia;
use App\Filament\Media\MultiUploadIntoFolderAction;
use App\Filament\Support\MediaPicker;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Media\MediaLibrary;
use App\Support\Media\TenantPathGenerator;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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

    public function test_the_library_sorts_newest_first_and_never_without_a_sort(): void
    {
        $older = $this->media('uploads/older.png');
        $older->forceFill(['created_at' => now()->subDay()])->saveQuietly();
        $newer = $this->media('uploads/newer.png');

        Livewire::test(ListMedia::class)
            ->assertSet('tableSort', 'created_at:desc')
            ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
            // Clearing the sort, as the header's direction toggle does after "descending", keeps newest first
            ->set('tableSort', null)
            ->assertSet('tableSort', 'created_at:desc')
            // The header toggles between the two directions instead of clearing the sort
            ->call('sortTable', 'created_at')
            ->assertSet('tableSort', 'created_at:asc')
            ->assertCanSeeTableRecords([$older, $newer], inOrder: true)
            ->call('sortTable', 'created_at')
            ->assertSet('tableSort', 'created_at:desc');
    }

    public function test_sorting_by_name_follows_the_name_shown_on_each_file(): void
    {
        app()->setLocale('de');
        $named = function (string $name, array $title): Media {
            $media = $this->media("uploads/{$name}.png");
            $media->forceFill(['name' => $name])->replaceTranslations('title', $title)->saveQuietly();

            return $media;
        };
        // Shown as "Apfel", though its file name sorts last
        $apple = $named('zz-upload', ['de' => 'Apfel']);
        // No German title, so the English one is shown
        $birch = $named('aa-upload', ['en' => 'Birke']);
        // No title, so the file name is shown, in any letter case
        $cherry = $named('Cherry', []);
        $damson = $named('damson', ['de' => '']);
        // An empty German title falls back to the English one, which the file name sorts before
        $oak = $named('a-oak', ['de' => '', 'en' => 'Eiche']);
        $this->assertSame('Eiche', $oak->fresh()->pretty_name);

        foreach (['list', 'grid'] as $layout) {
            Livewire::test(ListMedia::class)
                ->set('layoutView', $layout)
                ->call('sortTable', 'name', 'asc')
                ->assertCanSeeTableRecords([$apple, $birch, $cherry, $damson, $oak], inOrder: true)
                ->call('sortTable', 'name', 'desc')
                ->assertCanSeeTableRecords([$oak, $damson, $cherry, $birch, $apple], inOrder: true);
        }

        // The library shows texts in the default content language whatever the interface
        // language is, so an English interface still sorts "Apfel" before "Birke"
        $apple->replaceTranslations('title', ['de' => 'Apfel', 'en' => 'Zucchini'])->saveQuietly();
        app()->setLocale('en');
        Livewire::test(ListMedia::class)
            ->call('sortTable', 'name', 'asc')
            ->assertCanSeeTableRecords([$apple, $birch, $cherry, $damson, $oak], inOrder: true);
    }

    public function test_a_file_url_is_absolute_on_the_host_the_editor_signed_in_through(): void
    {
        $media = $this->media('uploads/logo.svg');
        $this->app->instance('request', Request::create('https://dashboard.example.org/admin'));

        $this->assertSame('https://dashboard.example.org/storage/'.$media->path, $media->fresh()->url);
    }

    public function test_searching_the_library_and_the_picker_ignores_letter_case(): void
    {
        $report = $this->media('uploads/report.pdf', ['de' => 'Jahresbericht', 'en' => 'Annual Report']);
        $report->forceFill(['caption' => 'Haushalt Musterstadt'])->saveQuietly();
        $other = $this->media('uploads/other.pdf', ['de' => 'Sonstiges']);
        $panel = Livewire::test('curator-panel');

        foreach (['jahresBERICHT', 'ANNUAL report', 'musterstadt', 'HAUSHALT'] as $search) {
            Livewire::test(ListMedia::class)->searchTable($search)
                ->assertCanSeeTableRecords([$report])
                ->assertCanNotSeeTableRecords([$other]);
            $this->assertSame([$report->id], collect($panel->set('search', $search)->get('files'))->pluck('id')->all(), $search);
        }
    }

    public function test_an_upload_with_a_taken_file_name_gets_a_counting_suffix(): void
    {
        foreach (range(1, 3) as $ignored) {
            Livewire::test(CreateMedia::class)
                ->set('data.file', UploadedFile::fake()->image('Original.png'))
                ->call('create')
                ->assertHasNoFormErrors();
        }

        $directory = TenantPathGenerator::directory($this->tenant->id);
        $this->assertSame(
            ["{$directory}/original.png", "{$directory}/original-1.png", "{$directory}/original-2.png"],
            Media::orderBy('id')->pluck('path')->all(),
        );
        $this->assertSame(['Original', 'Original', 'Original'], Media::orderBy('id')->get()->map->getTranslation('title', 'de')->all());
    }

    public function test_a_file_name_without_latin_letters_or_far_too_long_still_gets_a_usable_path(): void
    {
        foreach (['日本語.png', str_repeat('bericht ', 60).'.png'] as $name) {
            Livewire::test(CreateMedia::class)
                ->set('data.file', UploadedFile::fake()->image($name))
                ->call('create')
                ->assertHasNoFormErrors();
        }

        [$symbols, $long] = Media::orderBy('id')->get()->all();
        $this->assertMatchesRegularExpression('#/[0-9a-z]{26}\.png$#', $symbols->path);
        $this->assertLessThanOrEqual(255, strlen($long->path));
        $this->assertStringStartsWith('bericht-bericht', $long->name);
        Storage::disk('public')->assertExists([$symbols->path, $long->path]);
    }

    public function test_upload_multiple_counts_up_past_taken_names_and_its_own_files(): void
    {
        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->image('Original.png'))
            ->call('create');

        Livewire::test(ListMedia::class)
            ->callAction(MultiUploadIntoFolderAction::class, ['files' => [UploadedFile::fake()->image('Original.png'), UploadedFile::fake()->image('Original.png')]])
            ->assertHasNoActionErrors();

        $this->assertSame(['original', 'original-1', 'original-2'], Media::orderBy('id')->pluck('name')->all());
    }

    public function test_the_picker_keeps_file_names_and_counts_up_like_the_library(): void
    {
        $this->assertTrue(MediaPicker::make('logo')->shouldPreserveFilenames());

        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->image('Original.png'))
            ->call('create');
        Livewire::test('curator-panel', ['settings' => [
            'acceptedFileTypes' => ['image/png'], 'isMultiple' => true, 'rules' => [], 'statePath' => 'data.media',
            'shouldPreserveFilenames' => true, 'pathGenerator' => TenantPathGenerator::class,
        ]])
            ->set('panelData.files_to_add', [UploadedFile::fake()->image('Original.png')])
            ->callAction('addFiles')
            ->assertHasNoFormErrors();

        $this->assertSame(['original', 'original-1'], Media::orderBy('id')->pluck('name')->all());
    }

    public function test_one_upload_button_replaces_create_and_upload_multiple(): void
    {
        Livewire::test(ListMedia::class)
            ->assertActionDoesNotExist('create')
            ->assertActionExists('curator_multi_upload', fn (MultiUploadIntoFolderAction $action): bool => $action->getLabel() === 'Upload' && $action->getModalHeading() === 'Upload' && $action->getIcon() === 'heroicon-o-arrow-up-tray')
            ->callAction('curator_multi_upload', ['files' => [UploadedFile::fake()->image('Hafen.png')]])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertSame(['hafen'], Media::pluck('name')->all());
        // The E2E helpers still open the single upload page directly, so it stays reachable
        $this->get(CreateMedia::getUrl(tenant: $this->tenant))->assertOk();
    }

    public function test_the_library_has_a_drop_overlay_that_hands_files_to_the_upload_action(): void
    {
        $html = $this->get(ListMedia::getUrl(tenant: $this->tenant))->assertOk()->getContent();

        $this->assertStringContainsString('Dateien hier ablegen', $html);
        $this->assertStringContainsString('Zum Hochladen in die Mediathek', $html);
        $this->assertStringNotContainsString('geöffneten Ordner', $html);
        $folder = MediaFolder::create(['name' => 'Hafen']);
        $this->assertStringContainsString('Zum Hochladen in den geöffneten Ordner', $this->get(ListMedia::getUrl(['folder' => $folder->id], tenant: $this->tenant))->getContent());
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString("mountAction('curator_multi_upload')", $html);
    }

    public function test_the_list_layout_shows_the_columns_editors_need_and_hides_the_technical_ones(): void
    {
        config(['curator.resource.default_layout' => 'list']);
        $media = $this->media('uploads/hafen.png');
        app()->setLocale('de');

        $library = Livewire::test(ListMedia::class)
            ->assertTableColumnExists('url', fn ($column): bool => $column->getLabel() === 'Vorschau', $media);
        $table = $library->instance()->getTable();

        $this->assertSame(['url', 'name', 'size', 'created_at'], array_keys($table->getVisibleColumns()));
        foreach (['ext', 'dimensions', 'disk', 'folder_path', 'created_at'] as $name) {
            $this->assertTrue($table->getColumn($name)->isToggleable(), $name);
        }

        $library->toggleAllTableColumns();
        $this->assertSame(
            ['url', 'name', 'ext', 'size', 'dimensions', 'disk', 'folder_path', 'created_at'],
            array_keys($library->instance()->getTable()->getVisibleColumns()),
        );
    }

    public function test_the_folder_column_shows_where_a_file_is_filed_by_folder_name(): void
    {
        config(['curator.resource.default_layout' => 'list']);
        $parent = MediaFolder::create(['name' => 'Test']);
        $child = MediaFolder::create(['name' => 'Text-Unterordner', 'parent_id' => $parent->id]);
        $filed = $this->media('uploads/filed.png');
        $filed->update(['folder_id' => $child->id]);
        $loose = $this->media('uploads/loose.png');
        app()->setLocale('de');

        Livewire::test(ListMedia::class, ['folder' => $child->id])
            ->assertTableColumnStateSet('folder_path', 'Test / Text-Unterordner', $filed);
        Livewire::test(ListMedia::class)
            ->assertTableColumnStateSet('folder_path', null, $loose)
            ->toggleAllTableColumns()
            ->assertSeeText('Oberste Ebene');

        // A renamed folder shows its new name right away
        $parent->update(['name' => 'Archiv']);
        Livewire::test(ListMedia::class, ['folder' => $child->id])
            ->assertTableColumnStateSet('folder_path', 'Archiv / Text-Unterordner', $filed);
    }

    public function test_dates_follow_the_interface_language(): void
    {
        config(['curator.resource.default_layout' => 'list']);
        $media = $this->media('uploads/hafen.png');
        $media->forceFill(['created_at' => '2026-12-15 11:39:00'])->saveQuietly();

        app()->setLocale('de');
        Livewire::test(ListMedia::class)->assertSeeText('15.12.2026')->assertDontSeeText('2026-12-15');

        app()->setLocale('en');
        Livewire::test(ListMedia::class)->assertSeeText('12/15/2026');
    }

    public function test_the_list_layout_has_the_same_sort_selects_as_the_grid(): void
    {
        config(['curator.resource.default_layout' => 'list']);
        $this->media('uploads/hafen.png');

        Livewire::test(ListMedia::class)
            ->assertSeeHtml('x-data="filamentTableSort"')
            ->assertSeeHtml('<option value="name">')
            ->assertSeeHtml('<option value="created_at">')
            // The table sorts by visible columns only, so a hidden one is no option
            ->assertDontSeeHtml('<option value="ext">')
            // The default sort applies while its column is hidden, so it stays the shown option
            ->toggleAllTableColumns(false)
            ->assertSeeHtml('<option value="created_at">')
            ->call('changeLayoutView')
            ->call('$refresh')
            ->assertSet('layoutView', 'grid')
            // The grid brings its own selects, without the storage directory
            ->assertSeeHtml('x-data="filamentTableSort"')
            ->assertDontSeeHtml('value="directory"');
    }
}
