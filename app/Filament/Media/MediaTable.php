<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\Media;
use App\Models\MediaFolder;
use Awcodes\Curator\Resources\Media\Tables\MediaTable as CuratorMediaTable;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Curator's media table, searching the title of each language instead of its raw JSON,
 * with a folder filter and an action that moves the selected files into a folder.
 */
class MediaTable extends CuratorMediaTable
{
    /** Filter value for files in no folder; folder ids are numeric, so it can't clash. */
    public const NO_FOLDER = 'none';

    public static function configure(Table $table): Table
    {
        $table = parent::configure($table)->searchable([...MediaPanel::translatedColumns('title'), 'caption', 'description']);

        return $table
            ->filters([
                SelectFilter::make('folder')
                    ->label(__('filament.media_folders.label'))
                    ->options(fn (): array => [self::NO_FOLDER => __('filament.media_folders.none')] + MediaFolder::paths()) // + keeps the folder ids as keys
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        self::NO_FOLDER => $query->whereNull('folder_id'),
                        default => $query->where('folder_id', $data['value']),
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('moveToFolder')
                    ->label(__('filament.media_folders.move'))
                    ->icon('heroicon-o-folder-arrow-down')
                    ->schema([MediaForm::folderField()])
                    ->action(function (Collection $records, array $data): void {
                        Media::query()->whereKey($records->modelKeys())->update(['folder_id' => $data['folder_id'] ?? null]);
                        Notification::make()->success()->title(__('filament.media_folders.moved'))->send();
                    })
                    ->deselectRecordsAfterCompletion(),
                ...$table->getToolbarActions(),
            ]);
    }
}
