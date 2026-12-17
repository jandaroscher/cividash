// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect } from 'vitest';
import { localeFromPath } from '@/utils/locale';

describe('localeFromPath', () => {
    it('reads English from the /en prefix', () => {
        expect(localeFromPath('/en')).toBe('en');
        expect(localeFromPath('/en/')).toBe('en');
        expect(localeFromPath('/en/download')).toBe('en');
    });

    it('reads German from every other path', () => {
        expect(localeFromPath('/')).toBe('de');
        expect(localeFromPath('/download')).toBe('de');
        expect(localeFromPath('/energie')).toBe('de');
    });
});
