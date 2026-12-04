<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use Awcodes\Curator\Actions\MultiUploadAction;
use Awcodes\Curator\Resources\Media\Pages\ListMedia as CuratorListMedia;

/** Curator's media list, whose "upload multiple" files the uploads into a chosen folder. */
class ListMedia extends CuratorListMedia
{
    public function getHeaderActions(): array
    {
        return array_map(
            fn ($action) => $action instanceof MultiUploadAction ? MultiUploadIntoFolderAction::make() : $action,
            parent::getHeaderActions(),
        );
    }
}
