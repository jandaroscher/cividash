// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { ref } from 'vue';
import ShareButton from '@/components/overlay/parts/ShareButton.vue';

const locale = ref('de');
vi.mock('@/composables/useLocale', () => ({
    useLocale: () => ({ currentLocale: locale }),
}));

describe('ShareButton', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        locale.value = 'de';
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, json: () => Promise.resolve({ image: null }) }));
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('opens the native share sheet with the tile URL', async () => {
        const share = vi.fn().mockResolvedValue();
        vi.stubGlobal('navigator', { share });
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2', tileTitle: 'CO2' } });

        await wrapper.find('button[aria-label="Kachel teilen"]').trigger('click');

        expect(share).toHaveBeenCalledWith({ title: 'CO2', url: `${window.location.origin}/tiles/co2` });
    });

    it('copies the English tile URL when native sharing is missing', async () => {
        locale.value = 'en';
        const writeText = vi.fn().mockResolvedValue();
        vi.stubGlobal('navigator', { clipboard: { writeText } });
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2-en' } });

        await wrapper.find('button[aria-label="Share tile"]').trigger('click');
        await flushPromises();

        expect(writeText).toHaveBeenCalledWith(`${window.location.origin}/en/tiles/co2-en`);
        expect(wrapper.text()).toContain('Link copied');
    });

    it('does not copy when the user cancels the share sheet', async () => {
        const writeText = vi.fn();
        vi.stubGlobal('navigator', {
            share: vi.fn().mockRejectedValue(Object.assign(new Error('cancel'), { name: 'AbortError' })),
            clipboard: { writeText },
        });
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2' } });

        await wrapper.find('button').trigger('click');
        await flushPromises();

        expect(writeText).not.toHaveBeenCalled();
    });

    it('adds the preview version so messengers fetch a fresh card', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
            ok: true,
            json: () => Promise.resolve({ image: 'https://demo.example.org/share/tiles/7.png?locale=de&v=abc123' }),
        }));
        const share = vi.fn().mockResolvedValue();
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2' } });
        await flushPromises();
        vi.stubGlobal('navigator', { share });

        await wrapper.find('button').trigger('click');

        expect(fetch).toHaveBeenCalledWith(expect.stringContaining('/api/v1/og-meta?path=%2Ftiles%2Fco2'));
        expect(share).toHaveBeenCalledWith({ title: undefined, url: `${window.location.origin}/tiles/co2?v=abc123` });
    });

    it('versions uploaded preview images by their URL', async () => {
        const image = 'https://demo.example.org/storage/media/1/seo.png';
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, json: () => Promise.resolve({ image }) }));
        const share = vi.fn().mockResolvedValue();
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2' } });
        await flushPromises();
        vi.stubGlobal('navigator', { share });

        await wrapper.find('button').trigger('click');

        expect(share.mock.calls[0][0].url).toMatch(new RegExp(`^${window.location.origin}/tiles/co2\\?v=[0-9a-z]+$`));
    });

    it('shares the plain URL when the preview lookup fails', async () => {
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')));
        const share = vi.fn().mockResolvedValue();
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2' } });
        await flushPromises();
        vi.stubGlobal('navigator', { share });

        await wrapper.find('button').trigger('click');

        expect(share).toHaveBeenCalledWith({ title: undefined, url: `${window.location.origin}/tiles/co2` });
    });

    it('keeps the version of the current language when the language changes mid-request', async () => {
        const answers = {};
        vi.stubGlobal('fetch', vi.fn((request) => new Promise((resolve) => {
            answers[request.includes('%2Fen%2F') ? 'en' : 'de'] = (v) => resolve({
                ok: true, json: () => Promise.resolve({ image: `https://demo.example.org/share/tiles/7.png?v=${v}` }),
            });
        })));
        const share = vi.fn().mockResolvedValue();
        const wrapper = mount(ShareButton, { props: { tileSlug: 'co2' } });
        locale.value = 'en';
        await flushPromises();
        answers.en('english');
        answers.de('german');
        await flushPromises();
        vi.stubGlobal('navigator', { share });

        await wrapper.find('button').trigger('click');

        expect(share).toHaveBeenCalledWith({ title: undefined, url: `${window.location.origin}/en/tiles/co2?v=english` });
    });
});
