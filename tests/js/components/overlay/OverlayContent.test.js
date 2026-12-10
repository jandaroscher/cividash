// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

import { describe, it, expect, vi } from 'vitest';
import { shallowMount } from '@vue/test-utils';
import Content from '@/components/overlay/parts/Content.vue';
import TextImageBlock from '@/components/blocks/TextImageBlock.vue';

vi.mock('@/composables/useLocale', () => ({
    useLocale: () => ({ currentLocale: { value: 'de' } }),
}));

function headings(tile) {
    const wrapper = shallowMount(Content, { props: { tile } });
    return wrapper.findAllComponents(TextImageBlock).map((block) => block.props('block').props.heading);
}

describe('Overlay content', () => {
    it('does not repeat the tile title as the heading of the first block', () => {
        const tile = {
            title: { de: 'Wohnbauoffensive', en: 'Housing' },
            background_blocks: [
                { type: 'text-image', props: { heading: 'Wohnbauoffensive', text: '<p>a</p>' } },
                { type: 'text-image', props: { heading: 'Wohnbauoffensive', text: '<p>b</p>' } },
            ],
        };

        expect(headings(tile)).toEqual(['', 'Wohnbauoffensive']);
    });

    it('drops an opening block that only repeated the tile title', () => {
        const tile = {
            title: 'Wohnbauoffensive',
            background_blocks: [
                { type: 'text-image', props: { heading: 'Wohnbauoffensive' } },
                { type: 'text-image', props: { heading: 'Beitrag', text: '<p>b</p>' } },
            ],
        };

        expect(headings(tile)).toEqual(['Beitrag']);
    });

    it('keeps a first block heading that differs from the tile title', () => {
        const tile = {
            title: { de: 'Wohnbauoffensive' },
            background_blocks: [{ type: 'text-image', props: { heading: 'Hintergrund', text: '<p>a</p>' } }],
        };

        expect(headings(tile)).toEqual(['Hintergrund']);
    });
});
