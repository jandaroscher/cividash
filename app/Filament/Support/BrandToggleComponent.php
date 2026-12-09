<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace App\Filament\Support;

use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\Components\ColorMaps\ComponentColorMap;
use Filament\Support\View\Components\ToggleComponent;

/**
 * Filament picks the lightest toggle shade with 3:1 contrast, which is the orange
 * dark-mode link shade 400 for the primary palette. Requiring 4.5:1 in light mode
 * selects the brand red #C83D10 again, as before Filament 4.
 */
class BrandToggleComponent extends ToggleComponent
{
    public function getColorMap(array $color): array
    {
        $gray = FilamentColor::getColor('gray');

        return ComponentColorMap::make($color)
            ->slot('bg', surface: $gray[50], minRatio: Color::WCAG_AA_TEXT, fallback: 900)
            ->slot('text', surface: 'oklch(1 0 0)', minRatio: Color::WCAG_AA_TEXT, fallback: 900)
            ->slot('dark:bg', surface: $gray[700], minRatio: Color::WCAG_AA_NON_TEXT, shouldStartFromDarkest: true, fallback: 200)
            ->get();
    }
}
