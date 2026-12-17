// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import './bootstrap';
import './utils/serverMeta';
import { createWebHistory } from 'vue-router';
import { createHead } from '@unhead/vue/client';
import { createCiviDashApp } from './createCiviDashApp';
import { setHydrating } from './ssr/context';
import { useBrandingStore } from './stores/branding';
import { useHelpStore } from './stores/help';
import { useHeaderStore } from './stores/header';
import { useFooterStore } from './stores/footer';
import { localeFromPath } from './utils/locale';
import { logError } from './lib/log.js';
import { installTracking } from './lib/tracking/index.js';

// Set by the server when it rendered the page: hydrate its HTML with the same state
// instead of fetching everything again and rendering from scratch.
const ssrState = window.__CIVIDASH_SSR_STATE__;

const { app, pinia, router } = createCiviDashApp({
    history: createWebHistory('/'),
    head: createHead(),
    ssr: Boolean(ssrState),
});

installTracking(router);

if (ssrState) {
    pinia.state.value = ssrState;
    // JSON cannot carry a Map, so the stores' caches come back empty.
    for (const store of Object.values(pinia.state.value)) {
        if (store && 'cache' in store) {
            store.cache = new Map();
        }
    }
    const branding = useBrandingStore(pinia);
    branding.applyTheme();
    if (branding.customFontName && branding.customFontFile) {
        branding.loadCustomFont(branding.customFontName, branding.customFontFile);
    }
    app.use(router);
    router.isReady().then(() => {
        setHydrating(true);
        app.mount('#app');
        setHydrating(false);
    });
} else {
    // Fetch branding, help, header and footer content before mounting.
    // Router is installed AFTER stores are populated so that router guards
    // (e.g. the /en redirect when English is disabled) see the real API values
    // instead of default store state during initial navigation.
    // The URL decides the language, not the one stored from the last visit.
    const defaultLocale = localeFromPath(window.location.pathname);

    Promise.all([
        useBrandingStore(pinia).fetch(),
        useHelpStore(pinia).loadHelpContent(),
        useHeaderStore(pinia).fetchConfig(defaultLocale),
        useFooterStore(pinia).fetchConfig(defaultLocale),
    ])
        .catch((error) => {
            logError('Failed to fetch settings, mounting app anyway:', error);
        })
        .then(() => {
            app.use(router);
            // Mount once the first route has resolved, so the header never shows the
            // language stored from the last visit before the route sets the current one.
            return router.isReady();
        })
        .catch((error) => {
            logError('Initial navigation failed, mounting app anyway:', error);
        })
        .then(() => app.mount('#app'));
}
