// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

// Preview server for trying server-side rendering against a running CiviDash instance.
// It serves the local build, renders tile detail pages with Vue SSR and passes every other
// request (API, media, admin) through to UPSTREAM. Not meant for production.
//
//   npm run build && npm run build:ssr
//   UPSTREAM=https://dashboard.example.org node scripts/ssr-preview/server.mjs
//
// Append ?ssr=0 to any URL to get today's client-only rendering from the same build.

import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../..', import.meta.url));
const upstream = new URL(process.env.UPSTREAM ?? 'http://localhost:8000');
const port = Number(process.env.PORT ?? 8787);

// The SSR bundle reads the API host from here (see resources/js/utils/api.js).
process.env.CIVIDASH_API_ORIGIN = upstream.origin;
process.env.CIVIDASH_PUBLIC_ORIGIN ??= `http://localhost:${port}`;
const { render } = await import(join(root, 'bootstrap/ssr/ssr.js'));
const manifest = JSON.parse(await readFile(join(root, 'public/build/manifest.json'), 'utf8'));

const SSR_ROUTE = /^\/(en\/)?tiles\/[^/]+\/?$/;
const MIME = { '.js': 'text/javascript', '.css': 'text/css', '.woff2': 'font/woff2', '.woff': 'font/woff', '.svg': 'image/svg+xml', '.png': 'image/png', '.json': 'application/json' };

function assetTags() {
    const entry = manifest['resources/js/app.js'];
    const css = [...manifest['resources/css/app.css'] ? [manifest['resources/css/app.css'].file] : [], ...(entry.css ?? [])];
    return [
        ...css.map((file) => `<link rel="stylesheet" href="/build/${file}">`),
        ...(entry.imports ?? []).map((key) => `<link rel="modulepreload" href="/build/${manifest[key].file}">`),
        `<script type="module" src="/build/${entry.file}"></script>`,
    ].join('\n    ');
}

// JSON inside <script> must not be able to close the tag.
const safeJson = (value) => JSON.stringify(value).replace(/</g, '\\u003c');

async function page(req, res, url) {
    const started = performance.now();
    const shell = await fetch(new URL(url.pathname + url.search, upstream), { headers: { accept: 'text/html' } });
    let html = await shell.text();

    const tenant = JSON.parse(html.match(/window\.__TENANT__ = (.*?);<\/script>/)?.[1] ?? 'null');
    html = html
        // No tracking from preview traffic.
        .replace(/<script>window\.__TRACKING__ = .*?<\/script>\s*/g, '')
        // Swap the upstream build for the local one.
        .replace(/<(link|script)[^>]*\/build\/assets\/[^>]*>(<\/script>)?\s*/g, '')
        // Re-added below, filled when rendered; older upstream shells lack it.
        .replace(/\s*<div id="teleports"><\/div>/g, '')
        .replace('</head>', `    ${assetTags()}\n</head>`);

    const wantSsr = SSR_ROUTE.test(url.pathname) && url.searchParams.get('ssr') !== '0';
    let mode = 'csr';
    let timing = '';
    if (wantSsr) {
        try {
            const out = await render(url.pathname + url.search, { tenant });
            html = html
                .replace('</head>', `<style id="ssr-theme">${out.themeCss}</style>\n</head>`)
                .replace('<div id="app"></div>', `<div id="app">${out.html}</div>\n    <div id="teleports">${out.teleports}</div>\n    <script>window.__CIVIDASH_SSR_STATE__ = ${safeJson(out.state)};</script>`);
            mode = 'ssr';
            timing = `, settings+data ${out.timings.settingsMs} ms, vue render ${out.timings.renderMs} ms`;
        } catch (error) {
            // Same as a production renderer should do: fall back to the client-only page.
            console.error('SSR failed, serving client-only page:', error);
        }
    }

    const ms = (performance.now() - started).toFixed(0);
    if (mode === 'csr') {
        html = html.replace('<div id="app"></div>', '<div id="app"></div>\n    <div id="teleports"></div>');
    }
    console.log(`${mode} ${url.pathname} ${ms} ms total${timing}`);
    res.writeHead(shell.status, {
        'content-type': 'text/html; charset=utf-8',
        'x-robots-tag': 'noindex',
        'x-render-mode': mode,
        'server-timing': `render;desc="${mode} incl. upstream";dur=${ms}`,
    });
    res.end(html);
}

async function asset(res, pathname) {
    const file = normalize(join(root, 'public', pathname));
    if (!file.startsWith(join(root, 'public/build'))) {
        res.writeHead(403).end();
        return;
    }
    try {
        const body = await readFile(file);
        res.writeHead(200, { 'content-type': MIME[extname(file)] ?? 'application/octet-stream', 'cache-control': 'public, max-age=31536000, immutable' });
        res.end(body);
    } catch {
        res.writeHead(404).end();
    }
}

async function proxy(req, res, url) {
    const upstreamRes = await fetch(new URL(url.pathname + url.search, upstream), {
        method: req.method,
        headers: { accept: req.headers.accept ?? '*/*', 'accept-language': req.headers['accept-language'] ?? '' },
        redirect: 'manual',
    });
    const headers = {};
    for (const name of ['content-type', 'cache-control', 'location', 'last-modified', 'etag']) {
        const value = upstreamRes.headers.get(name);
        if (value) headers[name] = value.replace(upstream.origin, '');
    }
    res.writeHead(upstreamRes.status, headers);
    res.end(Buffer.from(await upstreamRes.arrayBuffer()));
}

createServer(async (req, res) => {
    const url = new URL(req.url, `http://${req.headers.host}`);
    try {
        if (url.pathname.startsWith('/build/')) return await asset(res, url.pathname);
        const isPage = req.method === 'GET'
            && (req.headers.accept ?? '').includes('text/html')
            && !/^\/(api|admin|storage|filament|livewire|share|docs)(\/|$)/.test(url.pathname);
        if (isPage) return await page(req, res, url);
        return await proxy(req, res, url);
    } catch (error) {
        console.error(error);
        res.writeHead(502).end('Upstream error');
    }
}).listen(port, () => console.log(`SSR preview on http://localhost:${port} → ${upstream.origin}`));
