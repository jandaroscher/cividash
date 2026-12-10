// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

// Vue Router resolves a URL with a scheme as a path relative to the current page, so
// manual links to other sites, mail or phone must be plain anchors.
export function isAnchorUrl(url) {
    return /^(https?:|mailto:|tel:)/i.test(url || '');
}

export function isExternalUrl(url) {
    return /^https?:/i.test(url || '');
}

/** Component and attributes for a navigation link: RouterLink for app paths, <a> otherwise. */
export function navLink(url, routerAttrs = {}) {
    if (!isAnchorUrl(url)) {
        return { is: 'RouterLink', attrs: { to: url, ...routerAttrs } };
    }
    return {
        is: 'a',
        attrs: {
            href: url,
            ...(isExternalUrl(url) ? { target: '_blank', rel: 'noopener noreferrer' } : {}),
        },
    };
}
