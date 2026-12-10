<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Media;

use Illuminate\Validation\ValidationException;

/**
 * The header language switch of the other translatable pages (LocaleSwitcher), for the media
 * pages. The form keeps every language in its data and shows only this one, so switching
 * needs none of the package's per-language form juggling.
 */
trait SwitchesContentLocale
{
    public ?string $activeLocale = null;

    public function mountSwitchesContentLocale(): void
    {
        $this->activeLocale ??= config('app.default_content_locale');
    }

    protected function onValidationError(ValidationException $exception): void
    {
        parent::onValidationError($exception);

        $this->activeLocale = MediaForm::localeToShow($exception, $this->activeLocale ?? config('app.default_content_locale'));
    }

    /** @return list<string> */
    public function getTranslatableLocales(): array
    {
        return MediaForm::contentLocales();
    }
}
