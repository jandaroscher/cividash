// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { createRouter } from 'vue-router';
import { localeFromPath } from '../utils/locale';
import { useHeaderStore } from '../stores/header';

// Lazy-load page components for better performance
const HomePage = () => import('../components/pages/HomePage.vue');
const DynamicPage = () => import('../components/pages/DynamicPage.vue');
const NotFound = () => import('../components/pages/NotFound.vue');
const TilesPage = () => import('../components/pages/TilesPage.vue');
const TileDetailPage = () => import('../components/pages/TileDetailPage.vue');
const TileEmbedPage = () => import('../components/pages/TileEmbedPage.vue');

const routes = [
    {
        path: '/',
        name: 'home',
        component: HomePage,
    },
    {
        path: '/tiles',
        name: 'tiles',
        component: TilesPage,
    },
    {
        path: '/en/tiles',
        name: 'tiles-en',
        component: TilesPage,
        meta: { locale: 'en' },
    },
    {
        path: '/tiles/:slug',
        name: 'tile-detail',
        component: TileDetailPage,
    },
    {
        path: '/embed/tiles/:slug',
        name: 'tile-embed',
        component: TileEmbedPage,
        meta: { embed: true },
    },
    {
        path: '/en/embed/tiles/:slug',
        name: 'tile-embed-en',
        component: TileEmbedPage,
        meta: { locale: 'en', embed: true },
    },
    {
        path: '/en',
        name: 'home-en',
        component: HomePage,
        meta: { locale: 'en' },
    },
    {
        path: '/en/tiles/:slug',
        name: 'tile-detail-en',
        component: TileDetailPage,
        meta: { locale: 'en' },
    },
    {
        path: '/en/:slug+',
        name: 'page-en',
        component: DynamicPage,
        meta: { locale: 'en' },
    },
    {
        path: '/:slug+',
        name: 'page',
        component: DynamicPage,
        meta: { locale: 'de' },
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: NotFound,
    },
];

// One router per app instance: on the server every request renders its own app, and the
// guard must read that request's Pinia instead of whichever one is active.
export function createAppRouter(history, pinia) {
    const router = createRouter({
        history,
        routes,
    });

    // Router guard for locale handling
    router.beforeEach((to) => {
        // Redirect /en/ routes to German equivalent when English translation is disabled
        if (localeFromPath(to.path) === 'en') {
            const headerStore = useHeaderStore(pinia);
            if (!headerStore.englishTranslationActive) {
                const dePath = to.path.replace(/^\/en\/?/, '/') || '/';
                return { path: dePath, query: to.query, hash: to.hash };
            }
        }

        // Store locale in route meta for components to access
        to.meta = { ...to.meta, locale: to.meta?.locale ?? localeFromPath(to.path) };
    });

    return router;
}
