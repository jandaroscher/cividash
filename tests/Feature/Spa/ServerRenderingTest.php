<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Spa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServerRenderingTest extends TestCase
{
    use RefreshDatabase;

    private function rendered(array $overrides = []): array
    {
        return array_merge([
            'html' => '<div class="app-wrapper"><h1>Rendered tile</h1></div>',
            'teleports' => '<!--teleport start anchor--><!--teleport anchor-->',
            'state' => ['tiles' => ['tiles' => [], 'currentTile' => null], 'branding' => ['fontFaces' => (object) []]],
            'themeCss' => ':root{--primary-color:#123456}',
        ], $overrides);
    }

    public function test_pages_stay_client_rendered_without_a_renderer(): void
    {
        Http::fake();

        $body = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<div id="app"></div>', $body);
        $this->assertStringNotContainsString('__CIVIDASH_SSR_STATE__', $body);
        Http::assertNothingSent();
    }

    public function test_rendered_html_state_and_theme_land_in_the_page(): void
    {
        config(['dashboard.ssr.url' => 'http://renderer.test']);
        Http::fake(['renderer.test/render' => Http::response($this->rendered())]);

        $body = $this->get('/tiles/some-tile?filter=x')->getContent();

        $this->assertStringContainsString('<div id="app"><div class="app-wrapper"><h1>Rendered tile</h1></div></div>', $body);
        $this->assertStringContainsString('<div id="teleports"><!--teleport start anchor--><!--teleport anchor--></div>', $body);
        $this->assertStringContainsString('<style>:root{--primary-color:#123456}</style>', $body);
        // An empty object stays an object for the stores.
        $this->assertStringContainsString('"fontFaces":{}', $body);

        Http::assertSent(fn (Request $request) => $request->url() === 'http://renderer.test/render'
            && $request['url'] === '/tiles/some-tile'
            && $request['origin'] === 'http://localhost'
            && $request['tenant']['slug'] === 'default');
    }

    public function test_editor_text_cannot_break_out_of_the_state_script_or_the_style(): void
    {
        config(['dashboard.ssr.url' => 'http://renderer.test']);
        Http::fake(['renderer.test/render' => Http::response($this->rendered([
            'state' => ['pages' => ['currentPage' => ['title' => '</script><script>alert(1)</script>']]],
            'themeCss' => ':root{--font:"x</style><script>alert(1)</script>"}',
        ]))]);

        $body = $this->get('/')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function test_a_failing_renderer_falls_back_to_the_client_page(): void
    {
        config(['dashboard.ssr.url' => 'http://renderer.test']);
        Http::fake(['renderer.test/render' => Http::response(['error' => 'render failed'], 500)]);

        $body = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<div id="app"></div>', $body);
        $this->assertStringNotContainsString('__CIVIDASH_SSR_STATE__', $body);
    }

    public function test_an_unreachable_or_slow_renderer_falls_back_to_the_client_page(): void
    {
        config(['dashboard.ssr.url' => 'http://renderer.test']);
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $body = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<div id="app"></div>', $body);
    }

    public function test_after_a_failure_the_renderer_is_skipped_for_a_while(): void
    {
        config(['dashboard.ssr.url' => 'http://renderer.test']);
        Http::fake(['renderer.test/render' => Http::response(['error' => 'render failed'], 500)]);

        $this->get('/')->assertOk();
        $this->get('/tiles')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_unknown_pages_keep_their_404_status_when_rendered(): void
    {
        config(['dashboard.ssr.url' => 'http://renderer.test']);
        Http::fake(['renderer.test/render' => Http::response($this->rendered())]);

        $this->get('/tiles/does-not-exist')->assertNotFound()->assertSee('Rendered tile');
    }
}
