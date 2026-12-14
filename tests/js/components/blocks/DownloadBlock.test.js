// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

// @vitest-environment jsdom
// DOMPurify >= 3.4.6 (cross-realm instanceof hardening) strips every node under
// happy-dom; jsdom is realm-correct, so this file runs there, same as
// tests/js/utils/sanitizeHtml.test.js.
import { describe, it, expect, vi, beforeEach } from 'vitest';
import { shallowMount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import DownloadBlock from '@/components/blocks/DownloadBlock.vue';

vi.mock('@/utils/api', () => ({
    getApiBaseUrl: () => 'http://localhost',
}));

describe('DownloadBlock', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        // Mock fetch to prevent actual HEAD requests
        global.fetch = vi.fn().mockResolvedValue({
            headers: new Headers({ 'content-length': '1024' }),
        });
    });

    function createWrapper(blockProps = {}) {
        return shallowMount(DownloadBlock, {
            props: {
                block: {
                    type: 'download',
                    props: blockProps,
                },
            },
        });
    }

    it('renders heading when provided', () => {
        const wrapper = createWrapper({ heading: 'Downloads', items: [] });
        expect(wrapper.find('h2').text()).toBe('Downloads');
    });

    it('does not render heading when not provided', () => {
        const wrapper = createWrapper({ items: [] });
        expect(wrapper.find('h2').exists()).toBe(false);
    });

    it('renders download links for active items', () => {
        const wrapper = createWrapper({
            items: [
                { file: 'docs/report.pdf', title: 'Annual Report' },
                { file: 'docs/guide.pdf', title: 'User Guide' },
            ],
        });
        const links = wrapper.findAll('a[download]');
        expect(links).toHaveLength(2);
        expect(links[0].text()).toContain('Annual Report');
        expect(links[1].text()).toContain('User Guide');
    });

    it('sets correct href from file path', () => {
        const wrapper = createWrapper({
            items: [{ file: 'docs/report.pdf', title: 'Report' }],
        });
        const link = wrapper.find('a[download]');
        expect(link.attributes('href')).toBe('/storage/docs/report.pdf');
    });

    it('keeps full URLs as-is for href', () => {
        const wrapper = createWrapper({
            items: [{ file: 'https://cdn.example.com/file.pdf', title: 'Remote File' }],
        });
        expect(wrapper.find('a[download]').attributes('href')).toBe('https://cdn.example.com/file.pdf');
    });

    it('shows file extension', () => {
        const wrapper = createWrapper({
            items: [{ file: 'docs/report.pdf', title: 'Report' }],
        });
        expect(wrapper.text()).toContain('PDF');
    });

    it('filters out inactive items', () => {
        const wrapper = createWrapper({
            items: [
                { file: 'a.pdf', title: 'Active', is_active: true },
                { file: 'b.pdf', title: 'Inactive', is_active: false },
            ],
        });
        const links = wrapper.findAll('a[download]');
        expect(links).toHaveLength(1);
        expect(links[0].text()).toContain('Active');
    });

    it('handles empty items array', () => {
        const wrapper = createWrapper({ items: [] });
        expect(wrapper.findAll('a[download]')).toHaveLength(0);
    });

    it('handles missing items prop', () => {
        const wrapper = createWrapper({});
        expect(wrapper.findAll('a[download]')).toHaveLength(0);
    });

    it('renders description text when provided', () => {
        const wrapper = createWrapper({
            text: '<p>Download these files</p>',
            items: [],
        });
        expect(wrapper.html()).toContain('Download these files');
    });

    it('strips dangerous markup from description text (stored XSS)', () => {
        const wrapper = createWrapper({
            text: '<p>Safe text</p><img src="x" onerror="alert(1)"><script>alert(2)</script>',
            items: [],
        });
        const html = wrapper.html();
        expect(html).toContain('Safe text');
        expect(html).not.toContain('onerror');
        expect(html).not.toContain('<script>');
        expect(html).not.toContain('alert(2)');
    });

    it('limits the clickable area of the link to its content width', () => {
        const wrapper = createWrapper({
            items: [{ file: 'docs/report.pdf', title: 'Report' }],
        });
        const link = wrapper.find('a[download]');
        // The anchor must shrink to its content (inline-flex + w-fit) instead of
        // spanning the full row width (flex), so empty space next to the entry
        // is no longer clickable/focusable.
        expect(link.classes()).toContain('inline-flex');
        expect(link.classes()).toContain('w-fit');
        expect(link.classes()).not.toContain('flex');
        // Keep a large enough touch target for accessibility (WCAG target size).
        expect(link.classes()).toContain('min-h-11');
    });
    it('shows a cover image that links to the first file', () => {
        const wrapper = createWrapper({
            heading: 'Report',
            image: 'media/1/cover.png',
            image_alt: 'Cover of the report',
            items: [
                { file: 'docs/report.pdf', is_active: false },
                { file: 'docs/guide.pdf' },
            ],
        });
        const cover = wrapper.findComponent({ name: 'BlockImage' });
        expect(cover.exists()).toBe(true);
        expect(cover.props('src')).toBe('http://localhost/storage/media/1/cover.png');
        expect(cover.props('alt')).toBe('Cover of the report');
        expect(cover.element.parentElement.getAttribute('href')).toBe('/storage/docs/guide.pdf');
    });

    it('names the cover after the first file when it has no alt text', () => {
        const wrapper = createWrapper({
            image: 'media/1/cover.png',
            items: [{ file: 'docs/report-2024.pdf' }],
        });
        expect(wrapper.findComponent({ name: 'BlockImage' }).props('alt')).toBe('report-2024');
    });

    it('shows no cover without an image', () => {
        const wrapper = createWrapper({ items: [{ file: 'docs/report.pdf' }] });
        expect(wrapper.findComponent({ name: 'BlockImage' }).exists()).toBe(false);
    });
});
