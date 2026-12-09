// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import './bootstrap';
import { createWebHistory } from 'vue-router';
import { createHead } from '@unhead/vue/client';
import { createCiviDashApp } from './createCiviDashApp';
import { useBrandingStore } from './stores/branding';
import { useHelpStore } from './stores/help';
import { useHeaderStore } from './stores/header';
import { useFooterStore } from './stores/footer';
import { resolveLocale } from './utils/locale';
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
    // JSON cannot carry a Map, so the tile cache comes back empty.
    pinia.state.value.tiles.cache = new Map();
    useBrandingStore(pinia).applyTheme();
    app.use(router);
    router.isReady().then(() => app.mount('#app'));
} else {
    // Fetch branding, help, header and footer content before mounting.
    // Router is installed AFTER stores are populated so that router guards
    // (e.g. the /en redirect when English is disabled) see the real API values
    // instead of default store state during initial navigation.
    const defaultLocale = resolveLocale();

    Promise.all([
        useBrandingStore(pinia).fetch(),
        useHelpStore(pinia).loadHelpContent(),
        useHeaderStore(pinia).fetchConfig(defaultLocale),
        useFooterStore(pinia).fetchConfig(defaultLocale),
    ])
        .then(() => {
            app.use(router);
            app.mount('#app');
        })
        .catch((error) => {
            logError('Failed to fetch settings, mounting app anyway:', error);
            app.use(router);
            app.mount('#app');
        });
}
