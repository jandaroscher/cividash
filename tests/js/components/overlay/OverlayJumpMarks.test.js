// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import OverlayHeader from '@/components/overlay/parts/Header.vue';
import OverlayContent from '@/components/overlay/parts/Content.vue';

vi.mock('@/composables/useLocale', () => ({
    useLocale: () => ({ currentLocale: { value: 'de' } }),
}));

const tile = {
    id: 7,
    slug: { de: 'co2' },
    title: { de: 'CO2' },
    background_blocks: [
        { type: 'text', props: { text: '<p>Intro</p>' } },
        { type: 'slider', props: { jump_mark_label: 'Unser Engagement', items: [{ title: 'A' }] } },
    ],
};

describe('overlay jump marks', () => {
    beforeEach(() => setActivePinia(createPinia()));

    it('moves keyboard focus to the section it scrolls to', async () => {
        const content = mount(OverlayContent, { props: { tile }, attachTo: document.body, global: { stubs: { SliderBlock: true, TextBlock: true } } });
        const header = mount(OverlayHeader, { props: { tile }, attachTo: document.body, global: { stubs: { ExportDialog: true, ShareButton: true } } });
        Element.prototype.scrollIntoView = vi.fn();

        const jumpMark = header.find('a[href^="#"]');
        await jumpMark.trigger('click');

        const section = document.getElementById(jumpMark.attributes('href').slice(1));
        expect(section).not.toBeNull();
        expect(document.activeElement).toBe(section);

        header.unmount();
        content.unmount();
    });
});
