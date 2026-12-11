// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, vi, beforeEach } from 'vitest';
import { shallowMount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import OverlayHeader from '@/components/overlay/parts/Header.vue';
import { useOverlayStore } from '@/stores/overlay';

vi.mock('@/composables/useLocale', () => ({
    useLocale: () => ({ currentLocale: { value: 'de' } }),
}));

const tile = { id: 7, slug: { de: 'co2' }, title: { de: 'CO2' }, background_blocks: [{ type: 'slider', props: { items: [{ title: 'A' }] } }] };
const embedButton = 'button[aria-label="Kachel einbetten"]';
const exportButton = 'button[aria-label="Daten herunterladen"]';
const closeButton = 'button[aria-label="Overlay schließen"]';
const RouterLink = { name: 'RouterLink', props: ['to'], template: '<a><slot /></a>' };

describe('OverlayHeader', () => {
    beforeEach(() => setActivePinia(createPinia()));

    it('titles the overlay with a second-level heading', () => {
        const wrapper = shallowMount(OverlayHeader, { props: { tile, embeddable: true } });

        expect(wrapper.find('h2').text()).toBe('CO2');
    });

    it('titles the standalone tile page with the page heading', () => {
        const wrapper = shallowMount(OverlayHeader, { props: { tile, headingLevel: 'h1' } });

        expect(wrapper.find('h1').text()).toBe('CO2');
    });

    it('keeps the embed button and marks it as pressed in the embed view', async () => {
        const wrapper = shallowMount(OverlayHeader, { props: { tile, embeddable: true } });
        expect(wrapper.find(embedButton).attributes('aria-pressed')).toBe('false');

        await wrapper.find(embedButton).trigger('click');

        expect(useOverlayStore().view).toBe('embed');
        expect(wrapper.find(embedButton).attributes('aria-pressed')).toBe('true');
        expect(wrapper.find(embedButton).classes()).toContain('shadow-info');
        expect(wrapper.find(exportButton).exists()).toBe(true);

        await wrapper.find(embedButton).trigger('click');

        expect(useOverlayStore().view).toBe('info');
        expect(wrapper.find(embedButton).attributes('aria-pressed')).toBe('false');
    });

    it('stays in the embed view when the tile has no detail content', async () => {
        useOverlayStore().view = 'embed';
        const wrapper = shallowMount(OverlayHeader, { props: { tile: { ...tile, background_blocks: [] }, embeddable: true } });

        expect(wrapper.find(embedButton).attributes('aria-disabled')).toBe('true');

        await wrapper.find(embedButton).trigger('click');

        expect(useOverlayStore().view).toBe('embed');
    });

    it('returns to the details when the tile only has indicators', async () => {
        useOverlayStore().view = 'embed';
        const wrapper = shallowMount(OverlayHeader, { props: { tile: { ...tile, background_blocks: [], metrics: [{ id: 1 }] }, embeddable: true } });

        await wrapper.find(embedButton).trigger('click');

        expect(useOverlayStore().view).toBe('info');
    });

    // The standalone tile page reuses this header but has no embed view.
    it('offers no embed button on the standalone tile page', () => {
        useOverlayStore().view = 'embed';
        const wrapper = shallowMount(OverlayHeader, { props: { tile } });

        expect(wrapper.find(embedButton).exists()).toBe(false);
        expect(wrapper.find(exportButton).exists()).toBe(true);
    });

    it('offers sharing in the overlay and on the standalone tile page', () => {
        for (const embeddable of [true, false]) {
            const wrapper = shallowMount(OverlayHeader, { props: { tile, embeddable } });

            expect(wrapper.findComponent({ name: 'ShareButton' }).props('tileSlug')).toBe('co2');
        }
    });

    it('leads from the standalone tile page back to the dashboard instead of closing', () => {
        const wrapper = shallowMount(OverlayHeader, { props: { tile, headingLevel: 'h1' }, global: { stubs: { RouterLink } } });

        expect(wrapper.find(closeButton).exists()).toBe(false);
        expect(wrapper.findComponent({ name: 'RouterLink' }).props('to')).toEqual({ name: 'tiles' });
    });

    it('keeps the close button in the overlay', () => {
        const wrapper = shallowMount(OverlayHeader, { props: { tile, embeddable: true }, global: { stubs: { RouterLink } } });

        expect(wrapper.find(closeButton).exists()).toBe(true);
        expect(wrapper.findComponent({ name: 'RouterLink' }).exists()).toBe(false);
    });
});
