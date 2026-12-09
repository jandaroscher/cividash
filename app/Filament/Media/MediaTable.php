<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\Media;
use Awcodes\Curator\Resources\Media\Tables\MediaTable as CuratorMediaTable;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Curator's media table, searching like the picker (texts of each language, any letter case),
 * with an action that moves the selected files into a folder.
 */
class MediaTable extends CuratorMediaTable
{
    public static function configure(Table $table): Table
    {
        $table = parent::configure($table)
            ->searchUsing(fn (Builder $query, string $search): Builder => MediaPanel::whereSearchMatches($query, $search));

        return $table
            // Styles hide the sort select's empty choice for this table only (see admin-overrides.css)
            ->extraAttributes(['class' => 'media-library-table'])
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

    public static function getDefaultTableColumns(): array
    {
        // The stored name is a generated file name, which says little next to a document icon;
        // the grid shows the title, so the list does too, with the file name beneath it
        return array_map(fn (Column $column): Column => $column instanceof TextColumn && $column->getName() === 'name'
            ? $column->getStateUsing(fn (Media $record): string => $record->pretty_name)
                ->description(fn (Media $record): ?string => filled($record->title) ? "{$record->name}.{$record->ext}" : null)
            : $column, parent::getDefaultTableColumns());
    }
}
