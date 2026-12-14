<!--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
-->

<template>
  <div class="home-page">
    <PageView
      v-if="pageData"
      :page-data="pageData"
      :locale="locale"
    />
    <div
      v-else-if="loading"
      class="container text-center py-10"
    >
      <p>{{ messages.loading }}</p>
    </div>
    <div
      v-else-if="error"
      class="container py-10"
    >
      <div
        class="bg-red-50 border border-red-200 rounded-lg p-4"
        role="alert"
      >
        <p class="text-red-800">
          {{ messages.error }}
          {{ error.message || error }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { logError } from '../../lib/log.js';
import { ref, computed, watch, onMounted, onServerPrefetch } from 'vue';
import { useRoute } from 'vue-router';
import PageView from './PageView.vue';
import { usePagesStore } from '../../stores/pages';
import { isHydrating } from '../../ssr/context';

const route = useRoute();
const pagesStore = usePagesStore();

// Get locale from route meta or default to 'de'
const locale = computed(() => route.meta?.locale || 'de');

// After a server render the page is already in the restored store.
const hydrated = isHydrating();
const pageData = ref(hydrated ? pagesStore.currentPage : null);
const loading = ref(!pageData.value && !hydrated);
// The server already rendered the error box; take it over so hydration matches.
const error = ref(hydrated && !pageData.value ? (pagesStore.error ?? { message: locale.value === 'en' ? 'No content available' : 'Kein Inhalt verfügbar' }) : null);

// Centralized locale strings
const messages = computed(() => ({
    loading: locale.value === 'en' ? 'Loading homepage…' : 'Lade Startseite…',
    error: locale.value === 'en' ? 'Error loading homepage:' : 'Fehler beim Laden der Startseite:',
    noContent: locale.value === 'en' ? 'No content available' : 'Kein Inhalt verfügbar',
}));

async function loadPage() {
    loading.value = true;
    error.value = null;
    
    try {
        const data = await pagesStore.fetchRootPage(locale.value, true);
        if (data) {
            pageData.value = data;
        } else if (pagesStore.error) {
            error.value = pagesStore.error;
        } else {
            error.value = { message: messages.value.noContent };
        }
    } catch (err) {
        error.value = err;
        logError('Failed to load homepage:', err);
    } finally {
        loading.value = false;
    }
}

onServerPrefetch(loadPage);

onMounted(() => {
    if (!pageData.value && !hydrated) {
        loadPage();
    }
});

watch(locale, loadPage);
</script>

<style scoped>
.home-page {
    min-height: 50vh;
}
</style>
