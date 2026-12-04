<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Spa;

use App\Models\Tenant;
use App\Models\User;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveSiteTest extends TestCase
{
    use RefreshDatabase;

    private function deactivateSite(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->site_name = 'Demo City Dashboard';
        $settings->site_active = false;
        $settings->save();
    }

    public function test_active_site_serves_the_app(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="app"', false);
    }

    public function test_inactive_site_shows_the_unavailable_page_in_both_languages(): void
    {
        $this->deactivateSite();

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Demo City Dashboard')
            ->assertSee('Die Seite ist gerade nicht erreichbar.')
            ->assertSee('The page is currently not available.')
            ->assertDontSee('id="app"', false);
    }

    public function test_inactive_site_blocks_every_public_route_including_embeds(): void
    {
        $this->deactivateSite();

        $this->get('/en/some/page')->assertStatus(503);
        $this->get('/embed/tiles/some-tile')->assertStatus(503);
    }

    public function test_inactive_site_shows_the_theme_logo(): void
    {
        $branding = app(BrandingSettings::class);
        $branding->logo_url = 'branding/logo.png';
        $branding->save();
        $this->deactivateSite();

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('branding/logo.png', false)
            ->assertSee('alt="Demo City Dashboard"', false);
    }

    public function test_inactive_site_page_works_without_a_logo(): void
    {
        $this->deactivateSite();

        $this->get('/')
            ->assertStatus(503)
            ->assertDontSee('<img', false);
    }

    public function test_switching_one_dashboard_off_leaves_the_others_online(): void
    {
        $demoCity = Tenant::factory()->create(['slug' => 'demo-city', 'domain' => 'demo-city.test']);

        $this->actingAs(User::factory()->admin()->create());
        Filament::setTenant($demoCity);
        $this->deactivateSite();
        Filament::setTenant(null);
        app()->forgetInstance(GeneralSettings::class);

        $this->get('http://demo-city.test/')->assertStatus(503);

        // Settings are a container singleton; a real request starts with a fresh container.
        app()->forgetInstance(GeneralSettings::class);
        $this->get('http://unknown-host.test/')->assertOk();
    }
}
