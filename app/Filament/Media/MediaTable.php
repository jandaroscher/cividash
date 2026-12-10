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
        return array_map(fn (Column $column): Column => static::isNameColumn($column)
            ? static::sortByShownName($column)->getStateUsing(fn (Media $record): string => $record->pretty_name)
                ->description(fn (Media $record): ?string => filled($record->title) ? "{$record->name}.{$record->ext}" : null)
            : $column, parent::getDefaultTableColumns());
    }

    public static function getDefaultGridTableColumns(): array
    {
        return array_map(fn (object $column): object => static::isNameColumn($column)
            ? static::sortByShownName($column)
            : $column, parent::getDefaultGridTableColumns());
    }

    private static function isNameColumn(object $column): bool
    {
        return $column instanceof TextColumn && $column->getName() === 'name';
    }

    /**
     * Sorts by the name each file shows (pretty_name): its title in the current language, else
     * in the fallback language, else its file name; the stored name alone is often generated.
     */
    private static function sortByShownName(TextColumn $column): TextColumn
    {
        return $column->sortable(query: function (Builder $query, string $direction): Builder {
            $grammar = $query->getGrammar();
            $titles = array_map(
                fn (string $locale): string => 'nullif('.$grammar->wrap("title->{$locale}").", '')",
                array_unique([app()->getLocale(), config('app.fallback_locale')]),
            );

            return $query->orderByRaw('lower(coalesce('.implode(', ', $titles).', '.$grammar->wrap('name').')) '.($direction === 'desc' ? 'desc' : 'asc'));
        });
    }
}
