// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, beforeEach, vi } from 'vitest';

describe('serverDescription', () => {
    beforeEach(() => {
        vi.resetModules();
        window.history.replaceState({}, '', '/tiles/strom');
        document.head.innerHTML = '<meta name="description" content="Stromverbrauch 2023: 1.234,5 MWh.">';
    });

    it('keeps the description the server rendered for the first URL', async () => {
        const { serverDescription } = await import('@/utils/serverMeta');
        document.head.innerHTML = '<meta name="description" content="">';

        expect(serverDescription()).toBe('Stromverbrauch 2023: 1.234,5 MWh.');
    });

    it('has none after navigating to another URL', async () => {
        const { serverDescription } = await import('@/utils/serverMeta');
        window.history.pushState({}, '', '/tiles/wasser');

        expect(serverDescription()).toBe('');
    });
});
