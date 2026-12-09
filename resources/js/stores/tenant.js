// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { defineStore } from 'pinia';

// On the server there is no window; the renderer sets this store's state per request.
const bootTenant = () => (typeof window !== 'undefined' ? window.__TENANT__ : null);

export const useTenantStore = defineStore('tenant', {
    state: () => ({
        slug: bootTenant()?.slug ?? 'default',
        name: bootTenant()?.name ?? null,
        themeSlug: bootTenant()?.theme_slug ?? null,
    }),
});
