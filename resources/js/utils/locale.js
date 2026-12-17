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

/**
 * Resolve locale from various sources
 * Priority: localStorage > browser language > default
 * @returns {string} Resolved locale ('de' or 'en')
 */
export function resolveLocale() {
    if (typeof window === 'undefined') {
        return defaultLocale;
    }
    
    // 1. Try localStorage
    const stored = localStorage.getItem('locale');
    if (stored && supportedLocales.includes(stored)) {
        return stored;
    }
    
    // 2. Fallback to browser language (with SSR guard)
    if (typeof navigator !== 'undefined' && typeof navigator.language === 'string') {
        return navigator.language.startsWith('en') ? 'en' : defaultLocale;
    }
    
    // 3. Default fallback
    return defaultLocale;
}
