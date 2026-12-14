// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import Tooltip from '@/components/help/Tooltip.vue';

const rect = (left, top, width, height) => ({
    left, top, width, height, right: left + width, bottom: top + height, x: left, y: top,
});

let triggerRect;
const tooltipRect = rect(0, 0, 140, 36);

async function showTooltip(position) {
    const wrapper = mount(Tooltip, {
        props: { text: 'Embed tile', position, delay: 0 },
        slots: { default: '<button>x</button>' },
        attachTo: document.body,
    });
    await wrapper.find('[aria-describedby]').trigger('mouseenter');
    vi.runAllTimers();
    await nextTick();
    await nextTick();
    return wrapper;
}

const tooltipEl = () => document.querySelector('[role="tooltip"]');

describe('Tooltip', () => {
    beforeEach(() => {
        // The tooltip teleports into the page's #teleports container (app.blade.php).
        document.body.innerHTML = '<div id="teleports"></div>';
        vi.useFakeTimers();
        triggerRect = rect(500, 300, 36, 36);
        vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function () {
            return this.getAttribute('role') === 'tooltip' ? tooltipRect : triggerRect;
        });
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
        document.body.innerHTML = '';
    });

    it('places a left tooltip directly next to the trigger', async () => {
        const wrapper = await showTooltip('left');

        expect(tooltipEl().style.left).toBe(`${500 - 140 - 8}px`);
        expect(tooltipEl().style.top).toBe(`${300 + 18 - 18}px`);
        wrapper.unmount();
    });

    it('centres a top tooltip above the trigger', async () => {
        const wrapper = await showTooltip('top');

        expect(tooltipEl().style.left).toBe(`${500 + 18 - 70}px`);
        expect(tooltipEl().style.top).toBe(`${300 - 36 - 8}px`);
        wrapper.unmount();
    });

    it('is fixed-positioned before it is measured, so it shrinks to its content', async () => {
        const wrapper = mount(Tooltip, {
            props: { text: 'Embed tile', position: 'left', delay: 0 },
            slots: { default: '<button>x</button>' },
            attachTo: document.body,
        });
        await wrapper.find('[aria-describedby]').trigger('mouseenter');
        vi.runAllTimers();
        await nextTick();

        expect(tooltipEl().classList.contains('fixed')).toBe(true);
        wrapper.unmount();
    });

    it('follows the trigger when the page scrolls', async () => {
        const wrapper = await showTooltip('left');
        triggerRect = rect(500, 100, 36, 36);

        window.dispatchEvent(new Event('scroll'));
        await nextTick();

        expect(tooltipEl().style.top).toBe('100px');
        wrapper.unmount();
    });
});
