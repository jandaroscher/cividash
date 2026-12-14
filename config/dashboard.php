<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

return [

    /*
    |--------------------------------------------------------------------------
    | Demo reset schedule
    |--------------------------------------------------------------------------
    |
    | Controls whether the nightly `dashboard:reset --force` schedule (see
    | routes/console.php) is registered. This command re-activates the demo
    | admin accounts (test@example.com, demo@example.com) and wipes the
    | default tenant's content, so it must stay opt-in and only be enabled
    | on demo/reset instances, never on a real production install.
    |
    */

    'demo_reset' => env('DASHBOARD_DEMO_RESET', false),

    /*
    |--------------------------------------------------------------------------
    | Search engine indexing
    |--------------------------------------------------------------------------
    |
    | Set to false on test and staging instances. It overrides the "Allow
    | search engines" setting of every dashboard, also one copied over from a
    | production database, and adds "X-Robots-Tag: noindex, nofollow" to
    | every response.
    |
    */

    'search_indexing' => env('DASHBOARD_SEARCH_INDEXING', true),

    /*
    |--------------------------------------------------------------------------
    | Seeded admin password
    |--------------------------------------------------------------------------
    |
    | Password for the seeded admin accounts (test@example.com, demo@example.com).
    | If unset, the seeders generate a random password instead. Read through
    | config (not env() directly) so it still works when config is cached.
    |
    */

    'seed_admin_password' => env('SEED_ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Public API rate limit
    |--------------------------------------------------------------------------
    |
    | Requests per minute and client IP for the public read endpoints (tiles,
    | filters, config, content pages). One page view in the SPA triggers about
    | ten of these requests, and visitors behind a shared network (public
    | administration, companies, schools) share one IP, so the limit has to
    | cover many page views per minute.
    |
    */

    // An empty or zero value would reject every public request, so fall back to the default.
    'public_api_rate_limit' => (int) env('PUBLIC_API_RATE_LIMIT') ?: 300,

    // Exports are heavier than list requests. Dataset crawlers follow up to four download links per tile.
    'export_rate_limit' => (int) env('EXPORT_RATE_LIMIT') ?: 30,

    /*
    |--------------------------------------------------------------------------
    | Server-side rendering
    |--------------------------------------------------------------------------
    |
    | Base URL of the Node renderer (`npm run ssr:serve` after
    | `npm run build:ssr`), e.g. http://127.0.0.1:13714. Empty keeps the
    | client-only page. Pages then arrive with their content in the HTML, so
    | they show before the JavaScript has loaded and crawlers that do not run
    | JavaScript can read them. If the renderer fails or takes longer than the
    | timeout (seconds), the page falls back to the client-only version.
    |
    */
    'ssr' => [
        'url' => env('DASHBOARD_SSR_URL'),
        'timeout' => (float) env('DASHBOARD_SSR_TIMEOUT') ?: 2,
    ],

];
