// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

// Per-request facts the server renderer knows and the browser reads from window.location.
// Kept free of Node imports so browser code can import it; the renderer plugs in its
// request store (AsyncLocalStorage) via setServerContextSource().
let source = () => null;

export function setServerContextSource(fn) {
    source = fn;
}

/**
 * @returns {{ origin: string } | null} null in the browser
 */
export function serverContext() {
    return source();
}

let hydrating = false;

/**
 * True while the browser hydrates server-rendered HTML. Pages then already have their
 * data (restored into the stores) and must not show a loading state or fetch again.
 */
export function isHydrating() {
    return hydrating;
}

export function setHydrating(value) {
    hydrating = value;
}
