<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Spa;

use App\Models\Page;
use App\Models\Tenant;
use App\Models\Tile;
use App\Models\User;
use App\Settings\GeneralSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchIndexingTest extends TestCase
{
    use RefreshDatabase;

    private function allowIndexing(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->search_indexing = true;
        $settings->save();
    }

    public function test_new_dashboards_keep_search_engines_out(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertSame("User-agent: *\nDisallow: /\n", $response->getContent());
    }

    public function test_allowed_indexing_opens_public_pages_and_keeps_the_admin_closed(): void
    {
        $this->allowIndexing();

        $body = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString("Allow: /\n", $body);
        $this->assertStringContainsString("Disallow: /admin\n", $body);
        $this->assertStringNotContainsString("Disallow: /\n", $body);
    }

    public function test_public_pages_carry_noindex_until_indexing_is_allowed(): void
    {
        $this->get('/')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);

        $this->allowIndexing();
        app()->forgetInstance(GeneralSettings::class);

        $this->get('/')->assertOk()->assertDontSee('name="robots"', false);
    }

    public function test_indexing_is_set_per_dashboard(): void
    {
        $demoCity = Tenant::factory()->create(['slug' => 'demo-city', 'domain' => 'demo-city.test']);

        $this->actingAs(User::factory()->admin()->create());
        Filament::setTenant($demoCity);
        $this->allowIndexing();
        Filament::setTenant(null);
        app()->forgetInstance(GeneralSettings::class);

        $this->assertStringContainsString('Allow: /', $this->get('http://demo-city.test/robots.txt')->getContent());

        // Settings are a container singleton; a real request starts with a fresh container.
        app()->forgetInstance(GeneralSettings::class);
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('http://unknown-host.test/robots.txt')->getContent());
    }

    public function test_unknown_tile_and_page_urls_answer_not_found(): void
    {
        $this->get('/tiles/does-not-exist')->assertNotFound()->assertSee('id="app"', false);
        $this->get('/en/tiles/does-not-exist')->assertNotFound();
        $this->get('/does-not-exist')->assertNotFound();
        $this->get('/en/some/nested/page')->assertNotFound();
        $this->get('/embed/tiles/does-not-exist')->assertNotFound();
    }

    public function test_hidden_tiles_and_pages_answer_not_found(): void
    {
        Tile::create(['title' => ['de' => 'Intern'], 'slug' => ['de' => 'intern'], 'is_public' => false]);
        Page::create([
            'title' => ['de' => 'Entwurf'],
            'slug' => ['de' => 'entwurf'],
            'layout' => 'default',
            'is_public' => false,
            'blocks' => ['de' => []],
        ]);

        $this->get('/tiles/intern')->assertNotFound();
        $this->get('/entwurf')->assertNotFound();
    }

    public function test_existing_routes_stay_reachable(): void
    {
        Tile::create(['title' => ['de' => 'Energie', 'en' => 'Energy'], 'slug' => ['de' => 'energie', 'en' => 'energy']]);

        $this->get('/')->assertOk();
        $this->get('/en')->assertOk();
        $this->get('/tiles')->assertOk();
        $this->get('/en/tiles')->assertOk();
        $this->get('/tiles/energie')->assertOk();
        $this->get('/en/tiles/energy')->assertOk();
        $this->get('/embed/tiles/energie')->assertOk();
        $this->get('/en/embed/tiles/energy')->assertOk();
    }
}
