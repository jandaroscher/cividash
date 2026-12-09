<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\Media;
use Awcodes\Curator\Resources\Media\Tables\MediaTable as CuratorMediaTable;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Curator's media table, searching the title of each language instead of its raw JSON,
 * with an action that moves the selected files into a folder.
 */
class MediaTable extends CuratorMediaTable
{
    public static function configure(Table $table): Table
    {
        $table = parent::configure($table)->searchable([...MediaPanel::translatedColumns('title'), 'caption', 'description']);

        return $table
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
