<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Resources\MediaFolderResource\Pages;

use App\Filament\Resources\MediaFolderResource;
use App\Models\MediaFolder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMediaFolders extends ManageRecords
{
    protected static string $resource = MediaFolderResource::class;

    /** @var array<int, string> Full paths, loaded with each table query so they match the rows */
    protected array $folderPaths = [];

    /** @return array<int, string> */
    public function loadFolderPaths(): array
    {
        return $this->folderPaths = MediaFolder::paths();
    }

    public function folderPath(MediaFolder $folder): string
    {
        return $this->folderPaths[$folder->getKey()] ?? $folder->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
