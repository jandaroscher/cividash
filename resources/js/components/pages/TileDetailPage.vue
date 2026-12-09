<!--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
-->

<template>
  <div class="tile-detail-page">
    <NotFound v-if="isNotFound" />
    <div
      v-else-if="loading"
      class="container text-center py-10"
      role="status"
      aria-live="polite"
    >
      <p>{{ messages.loading }}</p>
    </div>
    <div
      v-else-if="error"
      class="container py-10"
      role="alert"
      aria-live="assertive"
    >
      <div class="bg-red-50 border border-red-200 rounded-lg p-4">
        <p class="text-red-800">
          {{ messages.errorPrefix }} {{ error.message || error }}
        </p>
      </div>
    </div>
    <div
      v-else-if="tile"
      class="tile-detail-content"
    >
      <OverlayHeader
        :tile="tile"
        heading-level="h1"
        @close="navigateBack"
      />
      <OverlayContent :tile="tile" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onServerPrefetch, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useHead, useSeoMeta } from '@unhead/vue';
import OverlayHeader from '../overlay/parts/Header.vue';
import OverlayContent from '../overlay/parts/Content.vue';
import NotFound from './NotFound.vue';
import { useTilesStore } from '../../stores/tiles';
import { getApiBaseUrl } from '../../utils/api';
import { isHydrating } from '../../ssr/context';
import { serverDescription } from '../../utils/serverMeta';

const route = useRoute();
const router = useRouter();
const tilesStore = useTilesStore();

const locale = computed(() => {
    if (route.meta?.locale) {
        return route.meta.locale;
    }
    if (route.path.startsWith('/en')) {
        return 'en';
    }
    return 'de';
});

const slug = computed(() => route.params.slug || null);

// After a server render the tile is already in the restored store. Taking it here, in
// setup, keeps the first client render identical to the server HTML.
const hydrated = isHydrating();
const tile = ref(hydrated ? tilesStore.currentTile : null);
const isNotFound = ref(hydrated && !tilesStore.currentTile && tilesStore.error?.status === 404);

const loading = computed(() => tilesStore.loading);
const error = computed(() => tilesStore.error);

const messages = computed(() => ({
    loading: locale.value === 'en' ? 'Loading tile…' : 'Lade Kachel…',
    errorPrefix: locale.value === 'en' ? 'Error loading tile:' : 'Fehler beim Laden der Kachel:',
}));

async function loadTile() {
    if (!slug.value) {
        isNotFound.value = true;
        return;
    }

    isNotFound.value = false;
    tile.value = null;

    const data = await tilesStore.fetchBySlug(slug.value, locale.value, true);

    if (data) {
        tile.value = data;
    } else if (tilesStore.error?.status === 404) {
        isNotFound.value = true;
    }
}

function navigateBack() {
    const routeName = locale.value === 'en' ? 'tiles-en' : 'tiles';
    router.push({ name: routeName });
}

function getLocalizedValue(value) {
    if (!value) return '';
    if (typeof value === 'string') return value;
    return value[locale.value] || value.de || value.en || '';
}

// Reactive meta tag management via @unhead/vue
const metaTitle = computed(() => {
    if (!tile.value) return '';
    return tile.value.meta?.title || getLocalizedValue(tile.value.title);
});

const metaDescription = computed(() => {
    if (!tile.value) return '';
    // Without an editor text the server writes one from the latest figure; keep it.
    return tile.value.meta?.description || serverDescription();
});

const metaImage = computed(() => {
    const image = tile.value?.meta?.image;
    if (!image) return null;
    return image.startsWith('http') ? image : `${getApiBaseUrl()}${image}`;
});

const currentUrl = computed(() =>
    typeof window !== 'undefined' ? window.location.href : '',
);

useHead({
    title: metaTitle,
});

useSeoMeta({
    description: metaDescription,
    ogType: 'website',
    ogTitle: metaTitle,
    ogDescription: metaDescription,
    ogImage: metaImage,
    ogUrl: currentUrl,
    twitterCard: 'summary_large_image',
    twitterTitle: metaTitle,
    twitterDescription: metaDescription,
    twitterImage: metaImage,
});

onServerPrefetch(loadTile);

onMounted(() => {
    if (!tile.value && !isNotFound.value) {
        loadTile();
    }
});

watch(
    () => [slug.value, locale.value],
    () => {
        loadTile();
    }
);
</script>

<style scoped>
.tile-detail-page {
    min-height: 50vh;
}
</style>
