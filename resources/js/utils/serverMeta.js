// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

// Read at boot, before the head manager rewrites the tags: the server-rendered
// head only belongs to the URL the page was loaded with.
const initialPath = window.location.pathname;
const initialDescription = document.querySelector('meta[name="description"]')?.content || '';

export function serverDescription() {
    return window.location.pathname === initialPath ? initialDescription : '';
}
