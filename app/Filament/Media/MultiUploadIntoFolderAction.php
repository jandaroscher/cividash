<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\Media;
use Awcodes\Curator\Actions\MultiUploadAction;

/** Curator's "upload multiple" with a folder that all uploaded files go into. */
class MultiUploadIntoFolderAction extends MultiUploadAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->schema([...$this->schema, MediaForm::folderField()])
            ->after(function (array $data): void {
                // The package creates the files without a folder; their new storage paths identify them
                if (filled($data['folder_id'] ?? null)) {
                    Media::query()->whereIn('path', array_column($data['files'], 'path'))->update(['folder_id' => $data['folder_id']]);
                }
            });
    }
}
