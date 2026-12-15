<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\MediaFolder;
use Awcodes\Curator\Actions\MultiUploadAction;
use Awcodes\Curator\Resources\Media\Pages\ListMedia as CuratorListMedia;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Column;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Curator's media list, browsed by folder: the table holds the files of the open folder
 * (the top level holds the files in no folder), and folders are created, renamed, moved
 * and deleted right here. Uploads go into the open folder unless another one is chosen.
 */
class ListMedia extends CuratorListMedia
{
    /** Newest first, the media table's default sort. */
    public const DEFAULT_SORT = 'created_at:desc';

    /** The open folder; links change it, so the client can't set one it can't see. */
    #[Url, Locked]
    public ?int $folder = null;

    protected ?MediaFolder $openFolder = null;

    /** @var array<int, string>|null folder paths for the folder column, read once per request */
    protected ?array $folderPaths = null;

    public function mount(): void
    {
        parent::mount();

        // Only folders of the current dashboard open; any other id falls back to the top level
        $this->openFolder = $this->folder === null ? null : MediaFolder::query()->find($this->folder);
        $this->folder = $this->openFolder?->getKey();
        $this->tableSort ??= self::DEFAULT_SORT;
    }

    /**
     * The grid's sort select shows an empty choice while no sort is set, so the default sort
     * (newest first) is always set explicitly, also when a header click clears the sort.
     */
    public function updatedTableSort(): void
    {
        $this->tableSort = filled($this->tableSort) ? $this->tableSort : self::DEFAULT_SORT;

        parent::updatedTableSort();
    }

    /** A header click after "descending" turns to "ascending" rather than to no sort, which would fall back to the default. */
    public function sortTable(?string $column = null, ?string $direction = null): void
    {
        if ($direction === null && $column !== null && $this->tableSort === "{$column}:desc") {
            $direction = 'asc';
        }

        parent::sortTable($column, $direction);
    }

    /** The full path of a folder ("Parent / Child"), or null for files in no folder. */
    public function folderPath(?int $folderId): ?string
    {
        return $folderId === null ? null : ($this->folderPaths ??= MediaFolder::paths())[$folderId] ?? null;
    }

    protected function currentFolder(): ?MediaFolder
    {
        return $this->openFolder ??= $this->folder === null ? null : MediaFolder::query()->find($this->folder);
    }

    public function table(Table $table): Table
    {
        // A search looks through every folder, so a file is found without knowing where it is filed
        return parent::table($table)->modifyQueryUsing(fn (Builder $query): Builder => filled($this->getTableSearch())
            ? $query
            : $query->where('folder_id', $this->currentFolder()?->getKey()));
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components(collect(parent::content($schema)->getComponents())
            ->flatMap(fn ($component): array => $component instanceof EmbeddedTable ? [View::make('filament.media.drop-overlay')->viewData(fn (): array => ['inFolder' => $this->currentFolder() !== null]), $this->folderBrowser(), $this->listSort(), $component] : [$component])
            ->all());
    }

    public function getHeaderActions(): array
    {
        $folderId = $this->currentFolder()?->getKey();

        // One upload button for one or many files; the page-wide drop overlay opens the same action
        return [
            ...array_filter(array_map(fn ($action) => match (true) {
                $action instanceof MultiUploadAction => MultiUploadIntoFolderAction::make()
                    ->label(__('filament.media.upload'))
                    ->modalHeading(__('filament.media.upload'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->fillForm(['folder_id' => $folderId]),
                $action instanceof CreateAction => null,
                default => $action,
            }, parent::getHeaderActions())),
            $this->createFolderAction(),
            // Grouped so the header stays one row inside a folder
            ActionGroup::make([$this->editFolderAction(), $this->deleteFolderAction()])
                ->label(__('filament.media_folders.label'))
                ->icon('heroicon-o-folder')
                ->color('gray')
                ->button()
                ->visible(fn (): bool => $this->currentFolder() !== null),
        ];
    }

    /**
     * The list layout sorts by its column headers alone; editors know the sort selects from the
     * grid, so the list shows them too, bound to the same table sort.
     */
    protected function listSort(): View
    {
        return View::make('filament.media.list-sort')
            // Follows the table actually built, so a layout switch never shows both sort bars
            ->visible(fn (): bool => ! $this->getTable()->hasColumnsLayout())
            ->viewData(fn (): array => [
                // Filament sorts by visible columns only; the default sort (created_at) applies even
                // while its column is hidden, so it stays an option and the select still shows it
                'columns' => collect($this->getTable()->getColumns())
                    ->filter(fn (Column $column): bool => $column->isSortable()
                        && (! $column->isToggledHidden() || $column->getName() === 'created_at'))
                    ->map(fn (Column $column): string => (string) $column->getLabel()),
            ]);
    }

    protected function folderBrowser(): View
    {
        return View::make('filament.media.folder-browser')->viewData(fn (): array => [
            'breadcrumbs' => $this->folderBreadcrumbs(),
            'folders' => $this->currentFolder() === null
                ? MediaFolder::query()->whereNull('parent_id')->get()
                : $this->currentFolder()->children()->get(),
        ]);
    }

    /** @return array<string, string> url => label, from the top level down to the open folder */
    protected function folderBreadcrumbs(): array
    {
        $trail = [];
        // The seen list stops at a cycle that a direct database edit could have left
        for ($folder = $this->currentFolder(); $folder && ! isset($trail[$folder->getKey()]); $folder = $folder->parent) {
            $trail[$folder->getKey()] = $folder->name;
        }

        return [static::getUrl() => __('filament.media.plural_label')]
            + Arr::mapWithKeys(array_reverse($trail, true), fn (string $name, int $id): array => [static::getUrl(['folder' => $id]) => $name]);
    }

    protected function createFolderAction(): Action
    {
        return Action::make('createFolder')
            ->label(__('filament.media_folders.create'))
            ->icon('heroicon-o-folder-plus')
            ->color('gray')
            ->schema([$this->folderNameField()])
            ->action(function (array $data): void {
                MediaFolder::create(['name' => $data['name'], 'parent_id' => $this->currentFolder()?->getKey()]);
                Notification::make()->success()->title(__('filament.media_folders.created'))->send();
            });
    }

    protected function editFolderAction(): Action
    {
        return Action::make('editFolder')
            ->label(__('filament.media_folders.edit'))
            ->icon('heroicon-o-pencil-square')
            ->color('gray')
            ->visible(fn (): bool => $this->currentFolder() !== null)
            ->fillForm(fn (): array => $this->currentFolder()->only(['name', 'parent_id']))
            ->schema([
                $this->folderNameField(),
                Select::make('parent_id')
                    ->label(__('filament.media_folders.parent'))
                    ->placeholder(__('filament.media_folders.top_level'))
                    // A folder can't move into itself or one of its own subfolders
                    ->options(fn (): array => Arr::except(MediaFolder::paths(), $this->currentFolder()->selfAndDescendantIds()))
                    ->searchable(),
            ])
            ->action(function (array $data): void {
                $this->currentFolder()->update($data);
                $this->folderPaths = null;
                Notification::make()->success()->title(__('filament-actions::edit.single.notifications.saved.title'))->send();
            });
    }

    protected function deleteFolderAction(): Action
    {
        return Action::make('deleteFolder')
            ->label(__('filament.media_folders.delete'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->visible(fn (): bool => $this->currentFolder() !== null)
            ->requiresConfirmation()
            ->modalDescription(__('filament.media_folders.delete_hint'))
            // Moving the contents up and deleting the folder succeed or fail together
            ->databaseTransaction()
            ->action(function (): void {
                $parentId = $this->currentFolder()->parent_id;
                $this->currentFolder()->delete();
                Notification::make()->success()->title(__('filament-actions::delete.single.notifications.deleted.title'))->send();
                $this->redirect(static::getUrl(array_filter(['folder' => $parentId])));
            });
    }

    protected function folderNameField(): TextInput
    {
        return TextInput::make('name')
            ->label(__('filament.media_folders.name'))
            ->required()
            ->maxLength(255);
    }
}
