<!--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
-->

<template>
  <button
    type="button"
    class="h-9 w-9 rounded-full flex items-center justify-center shrink-0 hover:shadow-info transition-shadow duration-200"
    :style="{ color: brandingStore.primaryColor }"
    :aria-label="labels.share"
    :title="copied ? labels.copied : labels.share"
    @click="share"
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
      <circle
        cx="18"
        cy="5"
        r="3"
      />
      <circle
        cx="6"
        cy="12"
        r="3"
      />
      <circle
        cx="18"
        cy="19"
        r="3"
      />
      <line
        x1="8.59"
        y1="13.51"
        x2="15.42"
        y2="17.49"
      />
      <line
        x1="15.41"
        y1="6.51"
        x2="8.59"
        y2="10.49"
      />
    </svg>
  </button>
  <span
    class="sr-only"
    aria-live="polite"
  >{{ copied ? labels.copied : '' }}</span>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useLocale } from '../../../composables/useLocale';
import { useBrandingStore } from '../../../stores/branding';
import { getApiBaseUrl } from '../../../utils/api';

/**
 * Shares the public tile URL. Its page carries the tile's Open Graph preview image,
 * so messengers and social networks show a card of the tile.
 */
const props = defineProps({
    tileSlug: { type: String, required: true },
    tileTitle: { type: String, default: null },
});

const brandingStore = useBrandingStore();
const { currentLocale } = useLocale();
const copied = ref(false);
let resetTimer = null;
onBeforeUnmount(() => clearTimeout(resetTimer));

const labels = computed(() => (currentLocale.value === 'en'
    ? { share: 'Share tile', copied: 'Link copied' }
    : { share: 'Kachel teilen', copied: 'Link kopiert' }));

const path = computed(() => `${currentLocale.value === 'en' ? '/en' : ''}/tiles/${encodeURIComponent(props.tileSlug)}`);

// WhatsApp caches a preview per shared URL, so a link shared again after the data or branding
// changed would keep the old card. The preview image's version makes it a new URL then.
// og:url stays canonical, so scrapers that key on og:url (Facebook) are not affected by this.
const previewVersion = ref(null);
// Only the browser needs the version; on the server the fetch would just slow down the render.
watch(path, async (current) => {
    previewVersion.value = null;
    try {
        const res = await fetch(`${getApiBaseUrl()}/api/v1/og-meta?path=${encodeURIComponent(current)}`);
        if (!res.ok) return;
        const { image } = await res.json();
        if (current === path.value && image) previewVersion.value = new URL(image).searchParams.get('v') ?? hash(image);
    } catch {
        // Without the version the plain URL still shares, only messenger caches may show an older card.
    }
}, { immediate: !import.meta.env.SSR });

// Uploaded SEO images carry no version parameter; their URL stands in for it.
function hash(text) {
    let h = 0;
    for (const char of text) h = (Math.imul(h, 31) + char.codePointAt(0)) | 0;
    return (h >>> 0).toString(36);
}

const url = computed(() => `${getApiBaseUrl()}${path.value}${previewVersion.value ? `?v=${previewVersion.value}` : ''}`);

async function share() {
    if (navigator.share) {
        try {
            await navigator.share({ title: props.tileTitle || undefined, url: url.value });
            return;
        } catch (error) {
            // The user closed the share sheet; nothing to fall back to.
            if (error?.name === 'AbortError') return;
        }
    }

    try {
        await navigator.clipboard.writeText(url.value);
        copied.value = true;
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => (copied.value = false), 3000);
    } catch {
        // Clipboard blocked (insecure context or denied): offer the URL to copy by hand.
        window.prompt(labels.value.share, url.value);
    }
}
</script>
