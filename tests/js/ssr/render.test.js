// @vitest-environment node
// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const ORIGIN = 'https://dashboard.example.org';

const tile = {
    id: 7,
    slug: 'renewable-energy',
    title: 'Renewable energy',
    description: 'Installed capacity in the city',
    categories: [],
    background_blocks: [],
    metrics: [{ name: 'Capacity by source', description: 'Photovoltaics, wind and biomass' }],
    icon: null,
    metric_definitions: [
        {
            metric_key: 'capacity',
            label: 'Installed capacity',
            unit: 'MW',
            indicator_type: 'small',
            values: [
                { period_key: '2023', value: 80.5 },
                { period_key: '2024', value: 93.9 },
            ],
        },
    ],
};

const page = { id: 3, slug: 'contact', title: 'Contact', blocks: [] };

const api = {
    '/api/v1/tiles/renewable-energy': { data: tile },
    '/api/v1/tiles': { data: [tile] },
    '/api/v1/filters': { data: { groups: [] } },
    '/api/v1/content/pages': { data: [page] },
    '/api/v1/content/pages/3': { data: page },
};

function respond(body, status = 200) {
    return Promise.resolve(new Response(typeof body === 'string' ? body : JSON.stringify(body), {
        status,
        statusText: String(status),
        headers: { 'content-type': 'application/json' },
    }));
}

describe('server render', () => {
    let calls;
    let fetchMock;

    beforeEach(() => {
        calls = [];
        // The renderer wraps the global fetch on import, so tests configure this mock instead.
        fetchMock = vi.fn((input, init = {}) => {
            const url = new URL(input);
            calls.push({ url, headers: init.headers ?? {} });
            const body = api[url.pathname];
            return body ? respond(body) : respond({ message: 'Not found' }, 404);
        });
        vi.stubGlobal('fetch', fetchMock);
        vi.resetModules();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    async function render(path, context = {}) {
        const { render: renderPage } = await import('../../../resources/js/ssr/entry.js');
        return renderPage(path, { origin: ORIGIN, tenant: { slug: 'demo-city' }, ...context });
    }

    it('puts the tile page content and its data for hydration into the result', async () => {
        const result = await render('/tiles/renewable-energy');

        expect(result.html).toContain('Renewable energy');
        expect(result.html).toContain('Photovoltaics, wind and biomass');
        expect(result.state.tiles.currentTile.slug).toBe('renewable-energy');
    });

    it('puts the current value into an embedded tile', async () => {
        const result = await render('/embed/tiles/renewable-energy');

        expect(result.html).toContain('Installed capacity');
        expect(result.html).toContain('93,9');
        expect(result.html).toContain('MW');
    });

    it('renders the not-found page for an unknown tile', async () => {
        const result = await render('/tiles/does-not-exist');

        expect(result.html).toContain('not-found-title');
    });

    it('calls the API at the internal origin with the public host and the visitor IP', async () => {
        await render('/tiles/renewable-energy', { apiOrigin: 'http://127.0.0.1:8000', ip: '203.0.113.9' });

        const tileCall = calls.find((call) => call.url.pathname === '/api/v1/tiles/renewable-energy');
        expect(tileCall.url.origin).toBe('http://127.0.0.1:8000');
        expect(tileCall.headers['X-Forwarded-Host']).toBe('dashboard.example.org');
        expect(tileCall.headers['X-Forwarded-Proto']).toBe('https');
        expect(tileCall.headers['X-Forwarded-For']).toBe('203.0.113.9');
    });

    it('keeps concurrent renders for different dashboards apart', async () => {
        // Each dashboard answers with its own tile title, after a delay so the renders interleave.
        fetchMock.mockImplementation((input, init = {}) => {
            const url = new URL(input);
            const host = init.headers['X-Forwarded-Host'];
            if (url.pathname === '/api/v1/tiles/renewable-energy') {
                const delay = host === 'a.example.org' ? 30 : 0;
                return new Promise((resolve) => setTimeout(resolve, delay))
                    .then(() => respond({ data: { ...tile, title: `Tile of ${host}` } }));
            }
            const body = api[url.pathname];
            return body ? respond(body) : respond({ message: 'Not found' }, 404);
        });
        const { render: renderPage } = await import('../../../resources/js/ssr/entry.js');

        const [a, b] = await Promise.all([
            renderPage('/tiles/renewable-energy', { origin: 'https://a.example.org', apiOrigin: 'http://backend' }),
            renderPage('/tiles/renewable-energy', { origin: 'https://b.example.org', apiOrigin: 'http://backend' }),
        ]);

        expect(a.html).toContain('Tile of a.example.org');
        expect(a.html).not.toContain('Tile of b.example.org');
        expect(b.html).toContain('Tile of b.example.org');
        expect(b.html).not.toContain('Tile of a.example.org');
    });

    it('fails instead of rendering an empty page when the API errors', async () => {
        fetchMock.mockImplementation(() => respond({ message: 'Too Many Attempts.' }, 429));

        await expect(render('/tiles/renewable-energy')).rejects.toThrow(/API request failed/);
    });

    it('does not cache a failed render', async () => {
        const { renderCached } = await import('../../../resources/js/ssr/entry.js');
        fetchMock.mockImplementationOnce(() => Promise.reject(new Error('connection refused')));

        await expect(renderCached('/tiles/renewable-energy', { origin: ORIGIN }, { ttlMs: 60000 })).rejects.toThrow();
        const retry = await renderCached('/tiles/renewable-energy', { origin: ORIGIN }, { ttlMs: 60000 });

        expect(retry.html).toContain('Renewable energy');
    });

    it('fails the render when an API answers with a broken body', async () => {
        fetchMock.mockImplementationOnce(() => respond('{"data": ', 200));

        await expect(render('/tiles/renewable-energy')).rejects.toThrow();
    });

    it('drops theme values that would break out of the CSS declaration', async () => {
        api['/api/v1/config/branding'] = { data: { primary_color: 'red;}body{display:none', secondary_color: '#00ff00' } };
        try {
            const result = await render('/tiles/renewable-energy');

            expect(result.themeCss).not.toContain('display:none');
            expect(result.themeCss).toContain('#00ff00');
        } finally {
            delete api['/api/v1/config/branding'];
        }
    });

    it('refuses to start without the backend origin', async () => {
        const { startServer } = await import('../../../resources/js/ssr/entry.js');

        await expect(startServer({})).rejects.toThrow(/SSR_API_ORIGIN/);
    });
});
