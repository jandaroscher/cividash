// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { AsyncLocalStorage } from 'node:async_hooks';
import { JSDOM } from 'jsdom';
import { renderToString } from 'vue/server-renderer';
import { createMemoryHistory } from 'vue-router';
import { createHead } from '@unhead/vue/server';
import { createCiviDashApp } from '../createCiviDashApp';
import { useBrandingStore } from '../stores/branding';
import { useHelpStore } from '../stores/help';
import { useHeaderStore } from '../stores/header';
import { useFooterStore } from '../stores/footer';
import { useDomWindow } from '../utils/sanitizeHtml';
import { setServerContextSource } from './context';
import { localeFromPath } from '../utils/locale';

const requests = new AsyncLocalStorage();
setServerContextSource(() => requests.getStore() ?? null);

// The app fetches its API at the public origin (getApiBaseUrl()). The renderer may sit next
// to the backend, so those calls go to apiOrigin instead, with the public host forwarded:
// the backend resolves the dashboard (tenant) from it.
const nodeFetch = globalThis.fetch;
globalThis.fetch = async (input, init = {}) => {
    const request = requests.getStore();
    if (!request || typeof input !== 'string' || !input.startsWith(`${request.origin}/`)) {
        return nodeFetch(input, init);
    }
    const target = request.apiOrigin ? request.apiOrigin + input.slice(request.origin.length) : input;
    const url = new URL(request.origin);
    const response = await nodeFetch(target, {
        ...init,
        headers: {
            ...init.headers,
            'X-Forwarded-Host': url.host,
            'X-Forwarded-Proto': url.protocol.slice(0, -1),
            // Rate limits count per visitor, not for the renderer as a whole.
            ...(request.ip ? { 'X-Forwarded-For': request.ip } : {}),
        },
        signal: init.signal ?? AbortSignal.timeout(5000),
    }).catch((error) => {
        request.failed = true;
        throw error;
    });
    // The stores swallow API errors and render an empty page; that page must not be served or cached.
    if (!response.ok && response.status !== 404) {
        request.failed = true;
    } else if (response.ok && response.headers.get('content-type')?.includes('json')) {
        // A broken body is swallowed the same way, so check it here.
        try {
            JSON.parse(await response.clone().text());
        } catch {
            request.failed = true;
        }
    }
    return response;
};

// DOMPurify needs a DOM to sanitize CMS HTML on the server. One window serves all requests.
useDomWindow(new JSDOM('').window);

/**
 * Render one public URL to HTML.
 *
 * @param {string} url Path and query, e.g. "/tiles/some-tile"
 * @param {object} context
 * @param {string} context.origin Public origin of the dashboard, e.g. "https://dashboard.example.org"
 * @param {string} [context.apiOrigin] Where to reach the backend from here, if not via the public origin
 * @param {{ slug: string, name?: string, theme_slug?: string }} [context.tenant]
 * @param {string} [context.ip] Visitor IP, forwarded to the API
 * @returns {Promise<{ html: string, teleports: string, state: object, themeCss: string }>}
 */
export function render(url, { origin, apiOrigin, tenant, ip } = {}) {
    const request = { origin, apiOrigin, ip, failed: false };
    return requests.run(request, async () => {
        const result = await renderApp(url, tenant);
        if (request.failed) {
            throw new Error(`An API request failed while rendering ${url}`);
        }
        return result;
    });
}

async function renderApp(url, tenant) {
    const { app, pinia, router } = createCiviDashApp({
        history: createMemoryHistory(),
        head: createHead(),
        ssr: true,
    });

    if (tenant) {
        pinia.state.value.tenant = {
            slug: tenant.slug ?? 'default',
            name: tenant.name ?? null,
            themeSlug: tenant.theme_slug ?? null,
        };
    }

    // The client reads these before mounting too; here the URL decides the locale.
    const locale = localeFromPath(url);
    const branding = useBrandingStore(pinia);
    await Promise.all([
        branding.fetch(),
        useHelpStore(pinia).loadHelpContent(),
        useHeaderStore(pinia).fetchConfig(locale),
        useFooterStore(pinia).fetchConfig(locale),
    ]);

    app.use(router);
    await router.push(url);
    await router.isReady();

    // Page components load their own data in onServerPrefetch, which renderToString awaits.
    const ctx = {};
    const html = await renderToString(app, ctx);

    const vars = {};
    branding.applyTheme({
        setProperty: (name, value) => { vars[name] = value; },
        removeProperty: (name) => { delete vars[name]; },
    });
    // The browser's setProperty rejects malformed values; in a style element they could open new rules.
    const declarations = Object.entries(vars)
        .filter(([name, value]) => /^--[\w-]+$/.test(name) && !/[;{}<>\\]/.test(String(value)))
        .map(([name, value]) => `${name}:${value}`);
    const themeCss = `:root{${declarations.join(';')}}${branding.fontFaceCss()}`;

    return {
        html,
        teleports: ctx.teleports?.['#teleports'] ?? '',
        state: pinia.state.value,
        themeCss,
    };
}

const cache = new Map();

/**
 * Render with a short-lived cache. Pages are public and the same for every visitor, so one
 * render can serve everyone until the TTL ends; concurrent misses share one render.
 */
export function renderCached(url, context, { ttlMs, maxEntries = 1000 }) {
    if (!ttlMs) {
        return render(url, context);
    }
    const key = `${context.origin}|${JSON.stringify(context.tenant ?? null)}|${url}`;
    const hit = cache.get(key);
    if (hit && hit.expires > Date.now()) {
        return hit.value;
    }
    const value = render(url, context);
    value.catch(() => {
        if (cache.get(key)?.value === value) cache.delete(key);
    });
    cache.delete(key);
    cache.set(key, { value, expires: Date.now() + ttlMs });
    if (cache.size > maxEntries) {
        cache.delete(cache.keys().next().value);
    }
    return value;
}

function readJson(req, limit = 64 * 1024) {
    return new Promise((resolve, reject) => {
        let body = '';
        req.on('data', (chunk) => {
            body += chunk;
            if (body.length > limit) {
                reject(new Error('Request body too large'));
                req.destroy();
            }
        });
        req.on('end', () => {
            try {
                resolve(JSON.parse(body));
            } catch (error) {
                reject(error);
            }
        });
        req.on('error', reject);
    });
}

/* eslint-disable no-console -- the renderer runs as its own server process and logs to stdout */

/**
 * HTTP renderer for the backend: POST /render {url, origin, tenant, ip} → {html, teleports, state, themeCss}.
 * The backend falls back to the client-only page whenever this fails or is slow.
 */
export async function startServer(env = globalThis.process.env) {
    const { createServer } = await import('node:http');
    const port = Number(env.SSR_PORT ?? 13714);
    const host = env.SSR_HOST ?? '127.0.0.1';
    const ttlMs = Number(env.SSR_CACHE_TTL ?? 60) * 1000;
    // Required: the origin in a render request comes from the visitor's Host header, so the
    // renderer must never send its API calls there.
    const apiOrigin = env.SSR_API_ORIGIN?.replace(/\/$/, '');
    if (!/^https?:\/\/[^/]+$/.test(apiOrigin ?? '')) {
        throw new Error('SSR_API_ORIGIN must be set to the backend origin, e.g. http://127.0.0.1:8080');
    }

    const server = createServer(async (req, res) => {
        if (req.method === 'GET' && req.url === '/health') {
            res.writeHead(200, { 'content-type': 'text/plain' }).end('ok');
            return;
        }
        if (req.method !== 'POST' || req.url !== '/render') {
            res.writeHead(404).end();
            return;
        }
        const started = performance.now();
        try {
            const { url, origin, tenant, ip } = await readJson(req);
            if (typeof url !== 'string' || !url.startsWith('/') || !/^https?:\/\/[^/]+$/.test(origin ?? '')) {
                res.writeHead(422, { 'content-type': 'application/json' }).end('{"error":"url and origin required"}');
                return;
            }
            const context = { origin, apiOrigin, tenant, ip: typeof ip === 'string' ? ip : undefined };
            const result = await renderCached(url, context, { ttlMs });
            res.writeHead(200, { 'content-type': 'application/json' }).end(JSON.stringify(result));
            console.log(`render ${origin}${url} ${Math.round(performance.now() - started)} ms`);
        } catch (error) {
            console.error('render failed:', error);
            res.writeHead(500, { 'content-type': 'application/json' }).end('{"error":"render failed"}');
        }
    });

    await new Promise((resolve) => server.listen(port, host, resolve));
    console.log(`CiviDash SSR renderer on http://${host}:${port}`);
    return server;
}

const { argv } = globalThis.process;
if (argv[1] && import.meta.url === (await import('node:url')).pathToFileURL(argv[1]).href) {
    await startServer();
}
