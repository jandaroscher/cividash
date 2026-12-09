// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { serverContext } from '../ssr/context';

/**
 * Public origin of the dashboard (e.g. https://dashboard.example.org).
 * On the server it is the origin of the request being rendered, so server and
 * browser build the same absolute URLs.
 * @returns {string} API base URL or empty string if not available
 */
export function getApiBaseUrl() {
    if (typeof window !== 'undefined') {
        return window.location.origin;
    }
    return serverContext()?.origin ?? '';
}
