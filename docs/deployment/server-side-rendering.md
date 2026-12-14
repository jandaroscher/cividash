# Server-side rendering (optional)

By default the backend sends an empty page shell and Vue renders every public page in the
browser. With server-side rendering (SSR) switched on, a small Node process renders the
same Vue app for each request, the backend puts the result into the shell, and the browser
takes over the existing HTML (hydration) instead of building it again.

What you get:

- Content shows before the JavaScript bundle has loaded. On a throttled connection the
  main content of a tile page appeared after about 1.5 s instead of 2.7 s.
- Visitors and crawlers without JavaScript (several AI crawlers among them) see the
  dashboard, tiles, values and CMS pages instead of an empty page.

What it costs: a second process to run and watch, and about 100 to 500 ms of render time on
a cache miss. SSR is off unless you configure it, and the site keeps working when the
renderer is down: the backend then serves the client-only page as before.

## How it works

1. A visitor requests a public page. `SpaController` resolves meta tags and the dashboard
   (tenant) as usual.
2. If `DASHBOARD_SSR_URL` is set, the backend posts `{url, origin, tenant, ip}` to
   `{DASHBOARD_SSR_URL}/render`.
3. The renderer runs the Vue app for that URL. It loads its data from the public API like
   the browser does, with the public host in `X-Forwarded-Host` so the backend resolves the
   same dashboard, and the visitor IP in `X-Forwarded-For` so API rate limits count per
   visitor.
4. It answers with the page HTML, the store state, the theme CSS and the teleported
   elements. `app.blade.php` puts them into the page; the browser hydrates from the state
   without loading the data again.
5. If the renderer answers with an error, sends something unexpected or takes longer than
   `DASHBOARD_SSR_TIMEOUT`, the backend logs a warning and serves the client-only page. A
   render during which an API call failed (other than a 404) counts as an error, so an
   incomplete page is neither served nor cached. After a failure the backend skips the
   renderer for 30 seconds and serves client-only pages, so a slow renderer cannot tie up
   every PHP worker.

The renderer keeps each result for `SSR_CACHE_TTL` seconds per dashboard and URL. Pages are
public and the same for every visitor, so one render serves everyone in that window. Admin
changes therefore show up on server-rendered pages after at most that many seconds; the
browser loads fresh data on every later navigation anyway.

## Build and run

```bash
npm run build       # client bundle (public/build), needed as before
npm run build:ssr   # server bundle (bootstrap/ssr/entry.js)
SSR_API_ORIGIN=http://127.0.0.1:8080 npm run ssr:serve   # renderer on 127.0.0.1:13714
```

Rebuild and restart the renderer on every deployment, together with the client bundle. The
two must come from the same commit; otherwise hydration fails and the browser rebuilds the
page from scratch.

The renderer only needs Node.js 22 and the production dependencies (`npm ci --omit=dev`).
Run it under a process manager (systemd, supervisord, a container) that restarts it.
`GET /health` answers `ok`.

### Docker

The production Dockerfile has an optional `ssr` target:

```bash
docker build -f docker/production/Dockerfile --target ssr -t cividash-ssr:dev .
```

Run it next to `cividash-app` with `SSR_API_ORIGIN` pointing at the web container (e.g.
`http://cividash-web:8080`) and point the backend at it, e.g.
`DASHBOARD_SSR_URL=http://cividash-ssr:13714`. Keep the renderer reachable only from the
backend.

## Configuration

Backend (`.env`):

| Variable | Default | Meaning |
| --- | --- | --- |
| `DASHBOARD_SSR_URL` | empty | Base URL of the renderer. Empty switches SSR off. |
| `DASHBOARD_SSR_TIMEOUT` | `2` | Seconds to wait for a render before falling back. |

Renderer (environment of the Node process):

| Variable | Default | Meaning |
| --- | --- | --- |
| `SSR_HOST` | `127.0.0.1` | Interface to listen on. |
| `SSR_PORT` | `13714` | Port to listen on. |
| `SSR_CACHE_TTL` | `60` | Seconds a rendered page is reused. `0` renders every request. |
| `SSR_API_ORIGIN` | required | Where the renderer reaches the backend, e.g. `http://127.0.0.1:8080`. |

`SSR_API_ORIGIN` is required because the public origin in a render request comes from the
visitor's `Host` header; the renderer must not send requests to a host a visitor picked.
The backend must trust the renderer as a proxy (`TRUSTED_PROXIES`, default `*`). Otherwise
it ignores the forwarded host and serves every dashboard's API from the default dashboard.
After switching SSR on for a site with several dashboards, open one that is not the default
with JavaScript disabled and check that it shows its own content.

Each server-rendered page holds one PHP worker while the renderer makes about five API
calls to the same backend on a cache miss. Leave PHP-FPM enough workers for both, or the
renders run into `DASHBOARD_SSR_TIMEOUT` under load.

## Limits

- Parts that measure the browser window render after hydration: the masonry layout of the
  tile grid (the server sends a plain grid, which the browser then rearranges), the filter
  carousel and animations.
- Filter, search and tile parameters in the query string are applied in the browser after
  hydration. The backend sends the renderer only the path, so tracking parameters such as
  `utm_*` reuse the cached render.
