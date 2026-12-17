// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

/**
 * Centralized locale configuration and resolution utilities
 */

export const supportedLocales = ['de', 'en'];
export const defaultLocale = 'de';

/**
 * Locale a URL path stands for: /en and everything below it is English, the rest German.
 * @param {string} path
 * @returns {string} 'de' or 'en'
 */
export function localeFromPath(path) {
    return /^\/en(\/|$)/.test(path) ? 'en' : defaultLocale;
}
