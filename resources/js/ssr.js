// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { JSDOM } from 'jsdom';
import { renderToString } from 'vue/server-renderer';
import { createMemoryHistory } from 'vue-router';
import { createHead } from '@unhead/vue/server';
import { createCiviDashApp } from './createCiviDashApp';
import { useBrandingStore } from './stores/branding';
import { useHelpStore } from './stores/help';
import { useHeaderStore } from './stores/header';
import { useFooterStore } from './stores/footer';
import { useDomWindow } from './utils/sanitizeHtml';

// The app builds relative API URLs (getApiBaseUrl() is '' without a window), which Node's
// fetch rejects. Point them at the backend here.
// shortcut: process-wide, so one renderer serves one backend; a multi-tenant renderer needs
// a request-scoped fetch (tenant host header per render) instead of this global.
const nodeFetch = globalThis.fetch;
globalThis.fetch = (input, init) => nodeFetch(
    typeof input === 'string' && input.startsWith('/') ? `${globalThis.process.env.CIVIDASH_API_ORIGIN}${input}` : input,
    init,
);

// DOMPurify needs a DOM to sanitize CMS HTML on the server. One window serves all requests.
useDomWindow(new JSDOM('').window);

/**
 * Render one public URL to HTML.
 *
 * @param {string} url Path and query, e.g. "/tiles/some-tile"
 * @param {{ tenant?: { slug: string, name?: string, theme_slug?: string } }} context
 * @returns {Promise<{ html: string, teleports: string, state: object, themeCss: string, timings: object }>}
 */
export async function render(url, { tenant } = {}) {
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
    const started = performance.now();
    const locale = /^\/en(\/|$)/.test(url) ? 'en' : 'de';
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
    // Page components load their own data in onServerPrefetch, so this includes the tile.
    const fetched = performance.now();

    const ctx = {};
    const html = await renderToString(app, ctx);
    const rendered = performance.now();

    const vars = {};
    branding.applyTheme({
        setProperty: (name, value) => { vars[name] = value; },
        removeProperty: (name) => { delete vars[name]; },
    });
    const themeCss = `:root{${Object.entries(vars).map(([k, v]) => `${k}:${v}`).join(';')}}`;

    return {
        html,
        teleports: ctx.teleports?.['#teleports'] ?? '',
        state: pinia.state.value,
        themeCss,
        timings: { settingsMs: Math.round(fetched - started), renderMs: Math.round(rendered - fetched) },
    };
}
