<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Fabricator\PageBlocks;

use App\Filament\Concerns\HasBlockActiveToggleAction;
use App\Filament\Support\ImageMetadataFields;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\RichEditorConfig;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Z3d0X\FilamentFabricator\PageBlocks\PageBlock;

class DownloadBlock extends PageBlock
{
    protected static string $name = 'download';

    use HasBlockActiveToggleAction;

    public static function defineBlock(Block $block): Block
    {
        return $block
            ->label(__('filament.blocks.download.label'))
            ->icon('heroicon-o-arrow-down-tray')
            ->schema([
                TextInput::make('heading')
                    ->label(__('filament.blocks.download.heading'))
                    ->maxLength(255),
                RichEditorConfig::make('text')
                    ->label(__('filament.blocks.download.text')),
                ImageMetadataFields::make(
                    MediaPicker::make('image')
                        ->label(__('filament.blocks.download.image'))
                        ->acceptedFileTypes(['image/*'])
                        ->maxSize(5120),
                ),
                Repeater::make('items')
                    ->label(__('filament.blocks.download.items'))
                    ->addActionLabel(__('filament.actions.add_to_download_items'))
                    ->extraItemActions([
                        static::getBlockActiveToggleAction(),
                    ])
                    ->schema([
                        TextInput::make('title')
                            ->label(__('filament.blocks.download.title'))
                            ->maxLength(255)
                            ->helperText(__('filament.blocks.download.title_helper')),
                        MediaPicker::make('file')
                            ->label(__('filament.blocks.download.file'))
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/zip',
                            ])
                            ->maxSize(25600) // 25 MB
                            ->required(),
                        Hidden::make('is_active')
                            ->default(true)
                            ->afterStateHydrated(function (Hidden $component, $state): void {
                                if ($state === null) {
                                    $component->state(true);
                                }
                            }),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->defaultItems(1)
                    ->collapsible()
                    ->collapsed(),
                Hidden::make('is_active')
                    ->default(true)
                    ->afterStateHydrated(function (Hidden $component, $state): void {
                        if ($state === null) {
                            $component->state(true);
                        }
                    }),
            ]);
    }
}
