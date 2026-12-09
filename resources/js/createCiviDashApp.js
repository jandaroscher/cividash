// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { createApp, createSSRApp } from 'vue';
import { createPinia } from 'pinia';
import { vIntersectionObserver } from '@vueuse/components';
import App from './App.vue';
import { createAppRouter } from './router';

/**
 * Build a fresh app per call. The server renders one app per request, so nothing
 * here may live at module level (no shared Pinia, router or head between requests).
 *
 * @param {{ history: import('vue-router').RouterHistory, head: object, ssr?: boolean }} options
 */
export function createCiviDashApp({ history, head, ssr = false }) {
    const app = ssr ? createSSRApp(App) : createApp(App);
    const pinia = createPinia();
    app.use(pinia);
    app.use(head);
    app.directive('intersection-observer', vIntersectionObserver);
    const router = createAppRouter(history, pinia);

    return { app, pinia, router };
}
