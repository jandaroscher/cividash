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
use Illuminate\Support\Facades\DB;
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

    public function test_tile_slugs_with_umlauts_and_spaces_resolve(): void
    {
        Tile::create(['title' => ['de' => 'Über uns'], 'slug' => ['de' => 'über uns']]);

        $this->get('/tiles/%C3%BCber%20uns')->assertOk()->assertSee('<title>Über uns', false);
    }

    public function test_tile_slugs_with_slash_or_question_mark_resolve(): void
    {
        // Saved before slugs were normalised.
        $legacy = Tile::create(['title' => ['de' => 'Rad/Fuß']]);
        DB::table('tiles')->where('id', $legacy->id)->update(['slug' => json_encode(['de' => 'rad/fuß'])]);
        Tile::create(['title' => ['de' => 'Warum?'], 'slug' => ['de' => 'warum?']]);

        $this->get('/tiles/rad%2Ffu%C3%9F')->assertOk()->assertSee('<title>Rad/Fuß', false);
        $this->get('/tiles/warum%3F')->assertOk()->assertSee('<title>Warum?', false);
    }

    public function test_nested_pages_and_the_landing_page_stay_reachable(): void
    {
        $root = Page::create([
            'title' => ['de' => 'Start', 'en' => 'Home'],
            'slug' => ['de' => '/', 'en' => '/'],
            'layout' => 'landingpage',
            'blocks' => ['de' => [], 'en' => []],
        ]);
        $parent = Page::create([
            'title' => ['de' => 'Kontakt', 'en' => 'Contact'],
            'slug' => ['de' => 'kontakt', 'en' => 'contact'],
            'layout' => 'default',
            'blocks' => ['de' => [], 'en' => []],
        ]);
        Page::create([
            'title' => ['de' => 'Team', 'en' => 'Team'],
            'slug' => ['de' => 'team', 'en' => 'team'],
            'layout' => 'default',
            'parent_id' => $parent->id,
            'blocks' => ['de' => [], 'en' => []],
        ]);

        $this->get('/')->assertOk()->assertSee('<title>Start</title>', false);
        $this->get('/kontakt')->assertOk();
        $this->get('/kontakt/team')->assertOk();
        $this->get('/en/contact/team')->assertOk();
    }

    public function test_english_urls_redirect_to_german_while_english_is_off(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->english_translation_active = false;
        $settings->save();
        app()->forgetInstance(GeneralSettings::class);

        $this->get('/en/kontakt/team?x=1')->assertRedirect('/kontakt/team?x=1')->assertStatus(301);
        $this->get('/en')->assertRedirect('/')->assertStatus(301);
        $this->get('/en//evil.example')->assertRedirect('/evil.example');
        $this->get('/tiles')->assertOk()->assertDontSee('hreflang="en"', false);
    }

    public function test_an_inactive_site_wins_over_the_english_redirect(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->english_translation_active = false;
        $settings->site_active = false;
        $settings->save();
        app()->forgetInstance(GeneralSettings::class);

        $this->get('/en/kontakt')->assertStatus(503);
    }

    public function test_an_instance_locked_by_its_environment_never_opens_to_search_engines(): void
    {
        config(['dashboard.search_indexing' => false]);
        $this->allowIndexing();
        app()->forgetInstance(GeneralSettings::class);

        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->getContent());
        $this->get('/')->assertSee('<meta name="robots" content="noindex">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/api/v1/tiles')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_instances_without_the_lock_send_no_robots_header(): void
    {
        $this->allowIndexing();

        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    }
}
