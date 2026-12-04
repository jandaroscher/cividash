<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Media;

use App\Filament\Media\CreateMedia;
use App\Filament\Media\EditMedia;
use App\Filament\Media\ListMedia;
use App\Filament\Media\MultiUploadIntoFolderAction;
use App\Filament\Resources\MediaFolderResource\Pages\ManageMediaFolders;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Media\MediaLibrary;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MediaFolderTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->tenant = Tenant::create(['name' => 'Test Tenant', 'slug' => 'test-tenant']);
        $this->other = Tenant::create(['name' => 'Demo City', 'slug' => 'demo-city']);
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

    private function media(Tenant $tenant, string $path, ?MediaFolder $folder = null): Media
    {
        Storage::disk('public')->put($path, UploadedFile::fake()->image(basename($path))->getContent());
        $media = app(MediaLibrary::class)->adopt($path, $tenant->id);
        $media->forceFill(['folder_id' => $folder?->id])->saveQuietly();

        return $media;
    }

    private function folder(string $name, ?MediaFolder $parent = null, ?Tenant $tenant = null): MediaFolder
    {
        // Without events: the panel's tenancy would file every new record under the current dashboard
        return MediaFolder::withoutEvents(fn () => MediaFolder::create(['name' => $name, 'parent_id' => $parent?->id, 'tenant_id' => ($tenant ?? $this->tenant)->id]));
    }

    public function test_folders_are_created_nested_and_listed_by_their_full_path(): void
    {
        Livewire::test(ManageMediaFolders::class)
            ->callAction(CreateAction::class, ['name' => 'Reports'])
            ->assertHasNoFormErrors();
        $reports = MediaFolder::sole();

        Livewire::test(ManageMediaFolders::class)
            ->callAction(CreateAction::class, ['name' => '2026', 'parent_id' => $reports->id])
            ->assertHasNoFormErrors();
        $this->folder('Elsewhere', tenant: $this->other);

        $year = MediaFolder::where('name', '2026')->sole();
        $this->assertSame($this->tenant->id, $year->tenant_id);
        Livewire::test(ManageMediaFolders::class)
            ->assertCanSeeTableRecords([$reports, $year], inOrder: true)
            ->assertTableColumnStateSet('name', 'Reports / 2026', $year)
            ->assertCountTableRecords(2);
    }

    public function test_renaming_or_moving_a_folder_keeps_the_file_path(): void
    {
        $folder = $this->folder('Photos');
        $target = $this->folder('Archive');
        $media = $this->media($this->tenant, 'uploads/lake.png', $folder);
        $path = $media->path;

        Livewire::test(ManageMediaFolders::class)
            ->callTableAction(EditAction::class, $folder, ['name' => 'Lake photos', 'parent_id' => $target->id])
            ->assertHasNoTableActionErrors();

        $this->assertSame(['Lake photos', $target->id], [$folder->fresh()->name, $folder->fresh()->parent_id]);
        $this->assertSame($path, $media->fresh()->path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_a_folder_cannot_move_into_itself_or_its_subfolders(): void
    {
        $parent = $this->folder('Parent');
        $child = $this->folder('Child', $parent);
        $sibling = $this->folder('Sibling');

        Livewire::test(ManageMediaFolders::class)
            ->mountTableAction(EditAction::class, $parent)
            ->assertTableActionDataSet(['name' => 'Parent'])
            ->assertSchemaComponentExists('parent_id', 'mountedActionSchema0', fn (Select $field): bool => array_keys($field->getOptions()) === [$sibling->id])
            ->setTableActionData(['parent_id' => $child->id])
            ->callMountedTableAction()
            ->assertHasTableActionErrors(['parent_id']);

        $this->assertNull($parent->fresh()->parent_id);
    }

    public function test_a_folder_saved_outside_the_form_cannot_move_into_its_subfolder_either(): void
    {
        $parent = $this->folder('Parent');
        $child = $this->folder('Child', $parent);

        $this->expectException(ValidationException::class);
        $parent->update(['parent_id' => $child->id]);
    }

    public function test_deleting_a_folder_moves_its_files_and_subfolders_up_and_deletes_no_file(): void
    {
        $parent = $this->folder('Parent');
        $folder = $this->folder('Folder', $parent);
        $sub = $this->folder('Sub', $folder);
        $media = $this->media($this->tenant, 'uploads/lake.png', $folder);

        Livewire::test(ManageMediaFolders::class)->callTableAction(DeleteAction::class, $folder);

        $this->assertModelMissing($folder);
        $this->assertSame($parent->id, $sub->fresh()->parent_id);
        $this->assertSame($parent->id, $media->fresh()->folder_id);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_a_file_is_filed_into_a_folder_when_uploading_and_editing(): void
    {
        $folder = $this->folder('Photos');
        $other = $this->folder('Logos');

        Livewire::test(CreateMedia::class)
            ->set('data.file', UploadedFile::fake()->image('lake.png', 64, 48))
            ->set('data.folder_id', $folder->id)
            ->call('create')
            ->assertHasNoFormErrors();
        $media = Media::sole();
        $this->assertSame($folder->id, $media->folder_id);
        $path = $media->path;

        Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->assertSchemaStateSet(['folder_id' => $folder->id])
            ->fillForm(['folder_id' => $other->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($other->id, $media->fresh()->folder_id);
        $this->assertSame($path, $media->fresh()->path);
    }

    public function test_a_folder_of_another_dashboard_cannot_be_chosen(): void
    {
        $foreign = $this->folder('Foreign', tenant: $this->other);
        $media = $this->media($this->tenant, 'uploads/lake.png');

        Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->fillForm(['folder_id' => $foreign->id])
            ->call('save')
            ->assertHasFormErrors(['folder_id']);

        $this->assertNull($media->fresh()->folder_id);

        Livewire::test(ManageMediaFolders::class)
            ->callAction(CreateAction::class, ['name' => 'Sneaky', 'parent_id' => $foreign->id])
            ->assertHasActionErrors(['parent_id']);
        Livewire::test(ListMedia::class)
            ->callTableBulkAction('moveToFolder', [$media], ['folder_id' => $foreign->id])
            ->assertHasTableBulkActionErrors(['folder_id']);
        $this->assertNull($media->fresh()->folder_id);
    }

    public function test_many_folders_stay_sorted_by_path(): void
    {
        // Positions above 9 must sort as numbers, not as text
        $folders = collect(range(1, 12))->map(fn (int $i) => $this->folder(sprintf('Folder %02d', $i)));

        Livewire::test(ManageMediaFolders::class)->assertCanSeeTableRecords($folders->all(), inOrder: true);
    }

    public function test_moving_a_file_to_another_folder_in_the_picker_removes_it_from_the_open_folder(): void
    {
        $folder = $this->folder('Photos');
        $other = $this->folder('Logos');
        $media = $this->media($this->tenant, 'uploads/lake.png', $folder);

        $panel = Livewire::test('curator-panel')
            ->call('handleDirectoryChange', 'folder-'.$folder->id)
            ->mountAction('editItem', ['item' => ['id' => $media->id]])
            ->fillForm(['folder_id' => $other->id])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame($other->id, $media->fresh()->folder_id);
        $this->assertSame([], $panel->get('files'));
    }

    public function test_an_upload_into_a_folder_deleted_meanwhile_stays_at_the_top_level(): void
    {
        $folder = $this->folder('Photos');
        $panel = Livewire::test('curator-panel', ['settings' => ['acceptedFileTypes' => ['image/png'], 'isMultiple' => true, 'rules' => [], 'statePath' => 'data.media']])
            ->call('handleDirectoryChange', 'folder-'.$folder->id);
        $folder->delete();

        $panel->set('panelData.files_to_add', [UploadedFile::fake()->image('new.png')])
            ->callAction('addFiles')
            ->assertHasNoFormErrors();

        $this->assertNull(Media::sole()->folder_id);
    }

    public function test_the_library_filters_by_folder_and_moves_selected_files(): void
    {
        $folder = $this->folder('Photos');
        $filed = $this->media($this->tenant, 'uploads/filed.png', $folder);
        $loose = $this->media($this->tenant, 'uploads/loose.png');

        Livewire::test(ListMedia::class)
            ->assertTableFilterExists('folder', fn (SelectFilter $filter): bool => $filter->getOptions() === ['none' => __('filament.media_folders.none'), $folder->id => 'Photos'])
            ->filterTable('folder', $folder->id)
            ->assertCanSeeTableRecords([$filed])
            ->assertCanNotSeeTableRecords([$loose])
            ->filterTable('folder', 'none')
            ->assertCanSeeTableRecords([$loose])
            ->assertCanNotSeeTableRecords([$filed])
            ->callTableBulkAction('moveToFolder', [$loose], ['folder_id' => $folder->id])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame($folder->id, $loose->fresh()->folder_id);
    }

    public function test_upload_multiple_files_them_into_the_chosen_folder(): void
    {
        $folder = $this->folder('Photos');

        Livewire::test(ListMedia::class)
            ->callAction(MultiUploadIntoFolderAction::class, [
                'files' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.png')],
                'folder_id' => $folder->id,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame([$folder->id, $folder->id], Media::pluck('folder_id')->all());
    }

    public function test_the_picker_browses_folders_and_uploads_into_the_open_one(): void
    {
        $folder = $this->folder('Photos');
        $sub = $this->folder('Lakes', $folder);
        $foreign = $this->folder('Foreign', tenant: $this->other);
        $loose = $this->media($this->tenant, 'uploads/loose.png');
        $filed = $this->media($this->tenant, 'uploads/filed.png', $folder);

        $panel = Livewire::test('curator-panel', ['settings' => ['acceptedFileTypes' => ['image/png'], 'isMultiple' => true, 'rules' => [], 'statePath' => 'data.media']]);
        $ids = fn () => collect($panel->get('files'))->pluck('id')->all();
        $folders = fn () => collect($panel->get('subDirectories'))->pluck('label')->values()->all();

        $this->assertSame([$loose->id], $ids());
        $this->assertSame(['Photos'], $folders());
        $this->assertSame([__('filament.media.plural_label')], array_column($panel->get('breadcrumbs'), 'label'));

        $panel->call('handleDirectoryChange', 'folder-'.$folder->id);
        $this->assertSame([$filed->id], $ids());
        $this->assertSame(['Lakes'], $folders());
        $this->assertSame([__('filament.media.plural_label'), 'Photos'], array_column($panel->get('breadcrumbs'), 'label'));

        // A folder of another dashboard is not navigable
        $panel->call('handleDirectoryChange', 'folder-'.$foreign->id);
        $this->assertSame([$filed->id], $ids());

        $panel->call('handleDirectoryChange', 'folder-'.$sub->id)
            ->set('panelData.files_to_add', [UploadedFile::fake()->image('new.png')])
            ->callAction('addFiles')
            ->assertHasNoFormErrors();
        $new = Media::latest('id')->first();
        $this->assertSame($sub->id, $new->folder_id);
        $this->assertStringStartsWith('media/'.$this->tenant->id.'/', $new->path);
        $this->assertSame([$new->id], $ids());

        $panel->call('handleDirectoryChange', 'library');
        $this->assertSame([$loose->id], $ids());
    }
}
