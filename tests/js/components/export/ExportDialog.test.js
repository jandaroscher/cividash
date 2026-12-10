// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import ExportDialog from '@/components/export/ExportDialog.vue';
import { useBrandingStore } from '@/stores/branding';

vi.mock('@/composables/useLocale', () => ({
    useLocale: () => ({ currentLocale: { value: 'de' } }),
}));

function selectedDot(wrapper) {
    return wrapper.find('.choice-mark.rounded-full > span');
}

describe('export dialog', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
    });

    it('marks the selected format in the primary colour', () => {
        useBrandingStore().primaryColor = '#C8102E';
        const wrapper = mount(ExportDialog, { props: { open: true, scope: 'tile', tileSlug: 'co2' }, global: { stubs: { teleport: true } } });

        expect(selectedDot(wrapper).attributes('style')).toContain('background-color: #C8102E');
    });

    it('keeps the selected format visible when the primary colour matches the card background', () => {
        const branding = useBrandingStore();
        branding.primaryColor = '#FFFFFF';
        branding.cardBackgroundColor = '#ffffff';
        const wrapper = mount(ExportDialog, { props: { open: true, scope: 'tile', tileSlug: 'co2' }, global: { stubs: { teleport: true } } });

        expect(selectedDot(wrapper).attributes('style')).toContain('var(--text-primary-color');
    });

    it('keeps the ticks visible when the primary colour matches the card background', () => {
        const branding = useBrandingStore();
        branding.primaryColor = '#FFFFFF';
        branding.cardBackgroundColor = '#ffffff';
        branding.textInverseColor = '#191919';
        const wrapper = mount(ExportDialog, { props: { open: true, scope: 'tile', tileSlug: 'co2' }, global: { stubs: { teleport: true } } });
        const box = wrapper.find('.choice-mark:not(.rounded-full)');

        expect(box.attributes('style')).toContain('var(--text-primary-color');
        expect(box.find('svg').attributes('stroke')).toBe('#ffffff');
    });
});
