// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

/* global document, Element, KeyboardEvent */
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import OverlayHeader from '@/components/overlay/parts/Header.vue';
import OverlayContent from '@/components/overlay/parts/Content.vue';
import Overlay from '@/components/overlay/Overlay.vue';
import { useOverlayStore } from '@/stores/overlay';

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
    const mounted = [];

    beforeEach(() => {
        setActivePinia(createPinia());
        vi.spyOn(Element.prototype, 'scrollIntoView').mockImplementation(() => {});
    });

    afterEach(() => {
        mounted.splice(0).forEach((wrapper) => wrapper.unmount());
        vi.restoreAllMocks();
    });

    it('moves keyboard focus to the section it scrolls to', async () => {
        const content = mount(OverlayContent, { props: { tile }, attachTo: document.body, global: { stubs: { SliderBlock: true, TextBlock: true } } });
        const header = mount(OverlayHeader, { props: { tile }, attachTo: document.body, global: { stubs: { ExportDialog: true, ShareButton: true } } });
        mounted.push(content, header);

        const jumpMark = header.find('a[href^="#"]');
        await jumpMark.trigger('click');

        const section = document.getElementById(jumpMark.attributes('href').slice(1));
        expect(section).not.toBeNull();
        expect(document.activeElement).toBe(section);
    });

    it('moves keyboard focus to the target of an in-page link in the overlay content', async () => {
        useOverlayStore().openOverlay({ id: 7, title: 'Radwege' });
        const overlay = mount(Overlay, {
            attachTo: document.body,
            global: {
                stubs: {
                    teleport: true,
                    OverlayHeader: { template: '<header />' },
                    OverlayContent: { template: '<div><a href="#ziel">Zum Ziel</a><h3 id="ziel">Ziel</h3></div>' },
                },
            },
        });
        mounted.push(overlay);
        await overlay.vm.$nextTick();
        // jsdom-like environments have no smooth scrolling.
        overlay.find('aside').element.querySelectorAll('*').forEach((el) => { el.scrollTo = () => {}; });

        await overlay.find('a[href="#ziel"]').trigger('click');

        expect(document.activeElement).toBe(document.getElementById('ziel'));
    });

    describe('focus trap after a jump to a section', () => {
        function mountOverlay(content) {
            useOverlayStore().openOverlay({ id: 7, title: 'Radwege' });
            const overlay = mount(Overlay, {
                attachTo: document.body,
                global: {
                    stubs: {
                        teleport: true,
                        OverlayHeader: { template: '<header><button id="first">Schließen</button></header>' },
                        OverlayContent: { template: content },
                    },
                },
            });
            mounted.push(overlay);
            return overlay;
        }

        function pressTab() {
            const event = new KeyboardEvent('keydown', { key: 'Tab', bubbles: true, cancelable: true });
            document.dispatchEvent(event);
            return event;
        }

        it('wraps to the first control when the last section holds only text', () => {
            mountOverlay('<div><a href="/radwege">Mehr</a><div id="section-1" tabindex="-1"><p>Nur Text</p></div></div>');
            document.getElementById('section-1').focus();

            const event = pressTab();

            expect(event.defaultPrevented).toBe(true);
            expect(document.activeElement.id).toBe('first');
        });

        it('lets Tab continue into a link inside the focused section', () => {
            mountOverlay('<div><div id="section-1" tabindex="-1"><a href="/radwege">Mehr</a></div></div>');
            document.getElementById('section-1').focus();

            expect(pressTab().defaultPrevented).toBe(false);
        });
    });
});
