<!--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
-->

<template>
  <!-- On the tile page the site header above carries the shadow, so the title area stays flat and transparent. -->
  <div
    :class="standalone ? 'pt-6 pb-8' : 'py-8 px-6 xl:px-20 shadow-header'"
    :style="standalone ? undefined : { backgroundColor: 'var(--card-background-color, #FFFFFF)' }"
  >
    <div
      class="flex flex-col gap-6"
      :class="{ container: standalone }"
    >
      <RouterLink
        v-if="standalone"
        :to="{ name: currentLocale === 'en' ? 'tiles-en' : 'tiles' }"
        class="flex items-center gap-2 w-fit font-semibold hover:underline"
        :style="{ color: brandingStore.primaryColor }"
      >
        <svg
          xmlns="http://www.w3.org/2000/svg"
          width="16"
          height="16"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2.5"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <polyline points="15 18 9 12 15 6" />
        </svg>
        {{ currentLocale === 'en' ? 'Back to the dashboard' : 'Zur Dashboard-Übersicht' }}
      </RouterLink>
      <!-- Below md the buttons go above the title, so a long title keeps the full width. -->
      <div class="flex flex-col-reverse gap-4 md:flex-row md:justify-between">
        <component
          :is="headingLevel"
          v-if="tile"
          class="text-theme-primary font-bold text-theme-h1 hyphens-auto wrap-anywhere min-w-0"
        >
          {{ title }}
        </component>
        <div class="flex items-center justify-end gap-3 shrink-0">
          <button
            v-if="tileSlug"
            class="h-9 w-9 rounded-full flex items-center justify-center shrink-0 hover:shadow-info transition-shadow duration-200"
            :style="{ color: brandingStore.primaryColor }"
            :aria-label="currentLocale === 'en' ? 'Download data' : 'Daten herunterladen'"
            @click="exportDialogOpen = true"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="22"
              height="22"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
              <polyline points="7 10 12 15 17 10" />
              <line
                x1="12"
                y1="15"
                x2="12"
                y2="3"
              />
            </svg>
          </button>
          <ExportDialog
            v-if="tileSlug"
            :open="exportDialogOpen"
            scope="tile"
            :tile-slug="tileSlug"
            :tile-title="title"
            @close="exportDialogOpen = false"
          />
          <ShareButton
            v-if="tileSlug"
            :tile-slug="tileSlug"
            :tile-title="title"
          />
          <button
            v-if="tileSlug && embeddable"
            class="h-9 w-9 rounded-full flex items-center justify-center shrink-0 hover:shadow-info transition-shadow duration-200"
            :class="{ 'shadow-info': embedView, 'cursor-default': embedView && !hasDetails }"
            :style="{ color: brandingStore.primaryColor }"
            :aria-label="currentLocale === 'en' ? 'Embed tile' : 'Kachel einbetten'"
            :aria-pressed="embedView"
            :aria-disabled="embedView && !hasDetails"
            @click="toggleEmbedView"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="22"
              height="22"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <polyline points="16 18 22 12 16 6" />
              <polyline points="8 6 2 12 8 18" />
            </svg>
          </button>
          <button
            v-if="!standalone"
            class="h-9 rounded-full flex justify-center shrink-0 hover:shadow-info-close transition-shadow duration-200"
            :aria-label="currentLocale === 'en' ? 'Close overlay' : 'Overlay schließen'"
            @click="$emit('close')"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="36"
              height="36"
              viewBox="0 0 36 36"
            >
              <g>
                <g
                  fill="none"
                  stroke="#191919"
                  stroke-width="2"
                >
                  <circle
                    cx="18"
                    cy="18"
                    r="18"
                    stroke="none"
                  />
                  <circle
                    cx="18"
                    cy="18"
                    r="17"
                    fill="none"
                  />
                </g>
                <g transform="translate(10 10)">
                  <path
                    d="M6396.07-5129.94l16-16"
                    transform="translate(-6396.07 5145.938)"
                    fill="none"
                    stroke="#191919"
                    stroke-width="2"
                  />
                  <path
                    d="M0,16,16,0"
                    transform="translate(16) rotate(90)"
                    fill="none"
                    stroke="#191919"
                    stroke-width="2"
                  />
                </g>
              </g>
            </svg>
          </button>
        </div>
      </div>
      <div
        v-if="!embedView"
        class="flex flex-col xl:flex-row xl:justify-between xl:items-center gap-6"
      >
        <div class="flex flex-col gap-[10px]">
          <a
            v-for="mark in jumpMarks"
            :key="mark.sectionId"
            :href="`#${mark.sectionId}`"
            class="h-[26px] text-white flex flex-row w-fit"
            :style="{ backgroundColor: brandingStore.primaryColor }"
            @click.prevent="scrollToSection(mark.sectionId)"
          >
            <span
              class="w-[26px] block justify-center items-center flex"
              :style="{ backgroundColor: brandingStore.secondaryColor || brandingStore.primaryColor }"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                width="15.874"
                height="10.144"
                viewBox="0 0 15.874 10.144"
              >
                <g transform="translate(15.419 0.376) rotate(90)">
                  <g transform="translate(0.678 0.612)">
                    <path
                      d="M1.061,1.061l6.955,6.87L1.061,14.8"
                      transform="translate(-1.061 -1.061)"
                      fill="none"
                      stroke="#fff"
                      stroke-width="3"
                    />
                  </g>
                </g>
              </svg>
            </span>
            <span class="px-2 py-0.5">{{ mark.label }}</span>
          </a>
        </div>
        <div
          v-if="backgroundCategories && backgroundCategories.length > 0"
          class="flex flex-row gap-4"
        >
          <img
            v-for="cat in backgroundCategories"
            :key="cat.id"
            :alt="categoryTitle(cat)"
            :src="categoryIcon(cat)"
            width="100"
            loading="lazy"
          >
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useLocale } from '../../../composables/useLocale';
import { useBrandingStore } from '../../../stores/branding';
import { blockHasVisibleContent, buildVisibleJumpMarks } from '../../../utils/jumpMarks';
import ExportDialog from '../../export/ExportDialog.vue';
import ShareButton from './ShareButton.vue';
import { useOverlayStore } from '../../../stores/overlay';
import { resolveTileSlug } from '../../../utils/tileSlug';

const brandingStore = useBrandingStore();
const overlayStore = useOverlayStore();

const props = defineProps({
    tile: {
        type: Object,
        default: null,
    },
    // Only the side overlay renders the embed view; the standalone tile page does not.
    embeddable: {
        type: Boolean,
        default: false,
    },
    // h1 on the standalone tile page, h2 inside the overlay on a list page.
    headingLevel: {
        type: String,
        default: 'h2',
        validator: (value) => ['h1', 'h2'].includes(value),
    },
});

defineEmits(['close']);

const { currentLocale } = useLocale();

const exportDialogOpen = ref(false);
// Only the standalone tile page uses h1; there the header spans the page, so its content sits in the page container.
const standalone = computed(() => props.headingLevel === 'h1');
const embedView = computed(() => props.embeddable && overlayStore.view === 'embed');

// Mirrors what Content.vue renders: visible background blocks or indicators.
const hasDetails = computed(() => (props.tile?.background_blocks || []).some(blockHasVisibleContent) || props.tile?.metrics?.length > 0);

// Without detail content there is no info view to return to, so the embed view stays.
function toggleEmbedView() {
    if (!embedView.value) overlayStore.view = 'embed';
    else if (hasDetails.value) overlayStore.view = 'info';
}

const title = computed(() => {
    if (!props.tile) return 'Tile Details';
    return (
        props.tile.title?.[currentLocale.value] ||
        props.tile.title?.de ||
        props.tile.title ||
        'Tile Details'
    );
});

const tileSlug = computed(() => resolveTileSlug(props.tile, currentLocale.value));

const backgroundCategories = computed(() => {
    const groupKey = brandingStore.tileBackgroundCategoryGroupKey;
    if (!groupKey) return [];
    const categories = props.tile?.categories || [];
    return categories.filter(category => category.group?.key === groupKey);
});

// Only show a jump mark when its target section will actually be rendered with
// content in Content.vue - otherwise the link scrolls to an empty/non-existent
// section. The shared `buildVisibleJumpMarks` helper is the single
// source of truth for this, also used by Content.vue when assigning section ids.
const jumpMarks = computed(() => {
    if (!props.tile?.background_blocks) return [];
    return buildVisibleJumpMarks(props.tile.background_blocks);
});

function categoryIcon(cat) {
    if (!cat.icon) return '';
    if (typeof cat.icon === 'string') {
        return cat.icon;
    }
    return cat.icon[currentLocale.value] || cat.icon.de || cat.icon.en || '';
}

function categoryTitle(cat) {
    if (!cat.title) return '';
    if (typeof cat.title === 'string') {
        return cat.title;
    }
    return cat.title[currentLocale.value] || cat.title.de || cat.title.en || '';
}

function scrollToSection(sectionId) {
    const element = document.getElementById(sectionId);
    if (element) {
        // Move keyboard focus along with the view, so the next Tab continues in the section.
        element.focus({ preventScroll: true });
        // Find the sidebar container (parent of the overlay content)
        const sidebarContainer = element.closest('.overflow-y-auto');
        if (sidebarContainer) {
            const containerRect = sidebarContainer.getBoundingClientRect();
            const targetRect = element.getBoundingClientRect();
            const scrollTop = sidebarContainer.scrollTop + (targetRect.top - containerRect.top) - 20; // 20px offset
            sidebarContainer.scrollTo({
                top: scrollTop,
                behavior: 'smooth',
            });
        } else {
            // Fallback to standard scrollIntoView
            element.scrollIntoView({
                behavior: 'smooth',
            });
        }
    }
}
</script>
