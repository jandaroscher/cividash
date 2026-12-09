<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Resources;

use App\Filament\Resources\MediaFolderResource\Pages\ManageMediaFolders;
use App\Models\MediaFolder;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

/** Folders of the media library, listed below it in the navigation. */
class MediaFolderResource extends Resource
{
    protected static ?string $model = MediaFolder::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder';

    public static function getNavigationGroup(): ?string
    {
        return __('filament.navigation.groups.content');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('filament.media.plural_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.media_folders.plural_label');
    }

    public static function getModelLabel(): string
    {
        return __('filament.media_folders.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.media_folders.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('filament.media_folders.name'))
                ->required()
                ->maxLength(255),
            Select::make('parent_id')
                ->label(__('filament.media_folders.parent'))
                ->placeholder(__('filament.media_folders.top_level'))
                // A folder can't move into itself or one of its own subfolders
                ->options(fn (?MediaFolder $record): array => Arr::except(MediaFolder::paths(), $record?->selfAndDescendantIds() ?? []))
                ->searchable(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('filament.media_folders.name'))
                    ->state(fn (MediaFolder $record, ManageMediaFolders $livewire): string => $livewire->folderPath($record))
                    ->searchable(),
                TextColumn::make('media_count')
                    ->label(__('filament.media_folders.files'))
                    ->counts('media')
                    ->numeric(),
            ])
            // Listed by full path, so subfolders follow their parent. Ids and positions are integers written
            // into the SQL: bound, PostgreSQL sorts them as text, and MySQL has no `cast(? as integer)`.
            ->modifyQueryUsing(function (Builder $query, ManageMediaFolders $livewire): void {
                $ids = array_keys($livewire->loadFolderPaths());
                if ($ids !== []) {
                    $query->orderByRaw('case id '.collect($ids)->map(fn (int $id, int $position): string => "when {$id} then {$position}")->implode(' ').' end');
                }
            })
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    // Moving the contents up and deleting the folder succeed or fail together
                    ->databaseTransaction()
                    ->modalDescription(__('filament.media_folders.delete_hint')),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMediaFolders::route('/'),
        ];
    }
}
