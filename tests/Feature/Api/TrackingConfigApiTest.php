<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Api;

use App\Models\Tenant;
use App\Settings\TrackingSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingConfigApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_dashboard_without_tracking_hands_out_no_configuration(): void
    {
        $this->getJson('/api/v1/config/tracking')
            ->assertOk()
            ->assertExactJson(['data' => null]);
    }

    public function test_each_dashboard_hands_out_only_its_own_matomo_configuration(): void
    {
        $tracked = Tenant::factory()->create(['slug' => 'demo-city', 'domain' => 'demo-city.test']);
        Tenant::factory()->create(['slug' => 'other-city', 'domain' => 'other-city.test']);

        Filament::setTenant($tracked, isQuiet: true);
        $settings = app(TrackingSettings::class);
        $settings->matomo_url = 'https://matomo.example.org';
        $settings->matomo_site_id = '7';
        $settings->save();
        Filament::setTenant(null, isQuiet: true);
        app()->forgetInstance(TrackingSettings::class);

        $this->getJson('http://demo-city.test/api/v1/config/tracking')
            ->assertOk()
            ->assertExactJson(['data' => ['provider' => 'matomo', 'url' => 'https://matomo.example.org/', 'site_id' => '7']]);

        app()->forgetInstance(TrackingSettings::class);

        $this->getJson('http://other-city.test/api/v1/config/tracking')
            ->assertOk()
            ->assertExactJson(['data' => null]);
    }
}
