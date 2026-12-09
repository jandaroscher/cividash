// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

// Read at boot, before the head manager rewrites the tags: the server-rendered
// head only belongs to the URL the page was loaded with.
// On the server there is no window; the server renders no head tags, so nothing is lost.
const inBrowser = typeof window !== 'undefined';
const initialPath = inBrowser ? window.location.pathname : null;
const initialDescription = inBrowser ? document.querySelector('meta[name="description"]')?.content || '' : '';

export function serverDescription() {
    return inBrowser && window.location.pathname === initialPath ? initialDescription : '';
}
