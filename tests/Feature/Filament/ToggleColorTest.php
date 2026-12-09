<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Filament;

use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\Components\ToggleComponent;
use Tests\TestCase;

class ToggleColorTest extends TestCase
{
    public function test_switched_on_toggles_use_the_brand_red_in_light_mode(): void
    {
        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);
        $panel->boot();

        $primary = FilamentColor::getColor('primary');

        // The panel pins shade 600 to the brand red #C83D10; shade 500 has the same value, shade 400 is the orange dark-mode link tone.
        $this->assertSame($primary[600], $primary[500]);
        $this->assertContains('fi-bg-color-500', FilamentColor::getComponentClasses(ToggleComponent::class, 'primary'));
        $this->assertContains('fi-text-color-500', FilamentColor::getComponentClasses(ToggleComponent::class, 'primary'));
    }
}
