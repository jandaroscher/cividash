// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import DOMPurify from 'dompurify';

// In the browser DOMPurify is ready to use. In Node it is a factory that needs a DOM
// window, which the server renderer passes in via useDomWindow().
let purify = DOMPurify;

/**
 * @param {Window} domWindow e.g. new JSDOM('').window
 */
export function useDomWindow(domWindow) {
    purify = DOMPurify(domWindow);
    hookRegistered = false;
}

// Absolute links count as internal when they point at the site itself. The server has no
// window.location, so it gets the public origin from the renderer's environment.
function siteOrigin() {
    if (typeof window !== 'undefined') return window.location.origin;
    return globalThis.process?.env?.CIVIDASH_PUBLIC_ORIGIN ?? 'http://localhost';
}

/**
 * Check whether an href points to an external URL.
 *
 * Internal links include relative paths, hash anchors, mailto:, tel:,
 * and any absolute URL whose hostname matches `window.location.hostname`.
 *
 * @param {string|null|undefined} href
 * @returns {boolean}
 */
export function isExternalUrl(href) {
    if (!href) return false;

    // Hash anchors, relative paths, mailto, tel — always internal
    if (href.startsWith('#') || href.startsWith('/') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return false;
    }

    try {
        const origin = siteOrigin();
        const url = new URL(href, origin);

        // Only treat http(s) as potentially external
        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            return false;
        }

        return url.hostname !== new URL(origin).hostname;
    } catch {
        return false;
    }
}

// Register the DOMPurify hook once (ES module singleton)
let hookRegistered = false;

function ensureHookRegistered() {
    if (hookRegistered) return;
    hookRegistered = true;

    purify.addHook('afterSanitizeAttributes', (node) => {
        if (node.tagName !== 'A') return;

        const href = node.getAttribute('href');
        if (isExternalUrl(href)) {
            node.setAttribute('target', '_blank');
            node.setAttribute('rel', 'noopener noreferrer');
        }
    });
}

/**
 * Sanitize HTML with DOMPurify, automatically adding `target="_blank"` and
 * `rel="noopener noreferrer"` to external links.
 *
 * @param {string} html
 * @returns {string}
 */
export function sanitizeHtml(html) {
    ensureHookRegistered();

    return purify.sanitize(html, {
        ADD_ATTR: ['target', 'rel'],
    });
}
