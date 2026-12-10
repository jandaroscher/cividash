<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use App\Models\MediaFolder;
use Awcodes\Curator\Resources\Media\Pages\CreateMedia as CuratorCreateMedia;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Without a title, the file name becomes the title in the default content language.
 * Opened from a folder of the library, the new file goes into that folder by default.
 * The library's header no longer links here; the page stays for direct links and the E2E upload helper.
 */
class CreateMedia extends CuratorCreateMedia
{
    use SwitchesContentLocale;

    #[Url, Locked]
    public ?int $folder = null;

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }

    protected function afterFill(): void
    {
        // Only a folder of the current dashboard; the field would reject any other one on save
        $this->data['folder_id'] = $this->folder === null ? null : MediaFolder::query()->find($this->folder)?->getKey();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $default = config('app.default_content_locale');
        if (blank($data['title'][$default] ?? null)) {
            $data['title'][$default] = pathinfo((string) $data['originalFilename'], PATHINFO_FILENAME);
        }

        unset($data['originalFilename']);

        return $data;
    }
}
