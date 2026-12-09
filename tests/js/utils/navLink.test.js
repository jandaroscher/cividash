// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect } from 'vitest';
import { navLink } from '@/utils/navLink';

describe('navLink', () => {
    it('opens web links in a new tab', () => {
        expect(navLink('HTTPS://example.org/a')).toEqual({
            is: 'a',
            attrs: { href: 'HTTPS://example.org/a', target: '_blank', rel: 'noopener noreferrer' },
        });
    });

    it('renders mail and phone links as plain anchors in the same tab', () => {
        expect(navLink('mailto:info@example.org')).toEqual({ is: 'a', attrs: { href: 'mailto:info@example.org' } });
        expect(navLink('tel:+49941123')).toEqual({ is: 'a', attrs: { href: 'tel:+49941123' } });
    });

    it('routes app paths with the given router attributes', () => {
        expect(navLink('/themen', { activeClass: 'active' })).toEqual({
            is: 'RouterLink',
            attrs: { to: '/themen', activeClass: 'active' },
        });
    });

    it('never renders script URLs as anchors', () => {
        expect(navLink('javascript:alert(1)').is).toBe('RouterLink');
        expect(navLink('data:text/html,x').is).toBe('RouterLink');
    });
});
