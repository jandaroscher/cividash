<!--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
-->

<template>
  <Teleport to="#teleports">
    <div
      v-if="open"
      ref="dialogRoot"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 text-left"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="titleId"
      @click.self="close"
      @keydown.esc="close"
      @keydown.tab="onTab"
    >
      <div
        class="shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto px-6"
        :style="surfaceStyle"
      >
        <div
          class="py-6 border-b-2 flex items-start justify-between gap-4"
          :style="dividerStyle"
        >
          <div>
            <h2
              :id="titleId"
              class="text-xl font-bold"
              :style="textPrimaryStyle"
            >
              {{ titleWithScope }}
            </h2>
            <p
              class="mt-2 text-theme-base"
              :style="textPrimaryStyle"
            >
              {{ labels.description }}
            </p>
          </div>
          <button
            ref="closeButton"
            type="button"
            class="shrink-0 hover:opacity-70 transition-opacity"
            :style="textPrimaryStyle"
            :aria-label="labels.cancel"
            @click="close"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="24"
              height="24"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="M18 6L6 18" /><path d="M6 6l12 12" />
            </svg>
          </button>
        </div>

        <form
          :id="formId"
          class="py-6 space-y-6"
          @submit.prevent="submit"
        >
          <fieldset>
            <legend
              class="text-theme-base font-bold mb-2"
              :style="textPrimaryStyle"
            >
              {{ labels.format }}
            </legend>
            <div class="flex flex-wrap gap-x-4 gap-y-2">
              <label
                v-for="option in formats"
                :key="option.value"
                class="flex items-center gap-2 cursor-pointer text-theme-base"
                :style="textPrimaryStyle"
              >
                <input
                  v-model="format"
                  type="radio"
                  :value="option.value"
                  class="sr-only"
                >
                <span
                  class="choice-mark w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0"
                  :style="radioStyle(option.value)"
                  aria-hidden="true"
                >
                  <span
                    v-if="format === option.value"
                    class="w-2.5 h-2.5 rounded-full"
                    :style="{ backgroundColor: markColor }"
                  />
                </span>
                <span>{{ labels[option.label] }}</span>
              </label>
            </div>
          </fieldset>

          <fieldset>
            <legend
              class="text-theme-base font-bold mb-2"
              :style="textPrimaryStyle"
            >
              {{ labels.fields }}
            </legend>
            <div class="space-y-3">
              <label
                v-for="group in fieldGroups"
                :key="group.key"
                class="flex items-center gap-2 cursor-pointer text-theme-base"
                :style="textPrimaryStyle"
              >
                <input
                  type="checkbox"
                  class="sr-only"
                  :checked="isGroupFullySelected(group)"
                  @change="toggleGroup(group, $event.target.checked)"
                >
                <span
                  class="choice-mark w-5 h-5 border-2 flex items-center justify-center shrink-0"
                  :style="checkboxStyle(group)"
                  aria-hidden="true"
                >
                  <svg
                    v-if="isGroupFullySelected(group)"
                    xmlns="http://www.w3.org/2000/svg"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    :stroke="markIconColor"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <polyline points="20 6 9 17 4 12" />
                  </svg>
                  <svg
                    v-else-if="isGroupPartiallySelected(group)"
                    xmlns="http://www.w3.org/2000/svg"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    :stroke="markIconColor"
                    stroke-width="3"
                    stroke-linecap="round"
                  >
                    <line
                      x1="5"
                      y1="12"
                      x2="19"
                      y2="12"
                    />
                  </svg>
                </span>
                <span>{{ labels.groups[group.key] }}</span>
              </label>
            </div>
          </fieldset>

          <div
            v-if="localError"
            class="text-theme-base"
            role="alert"
            :style="{ color: 'var(--color-accent, #E30613)' }"
          >
            {{ localError }}
          </div>
        </form>

        <div
          class="py-6 border-t-2 flex justify-end gap-3"
          :style="dividerStyle"
        >
          <button
            type="button"
            class="px-4 py-2 text-theme-base font-bold hover:opacity-70 transition-opacity"
            :style="textPrimaryStyle"
            @click="close"
          >
            {{ labels.cancel }}
          </button>
          <button
            type="submit"
            :form="formId"
            :disabled="loading || selectedFields.length === 0"
            class="px-4 py-2 text-theme-base font-bold disabled:opacity-50"
            :style="{
              backgroundColor: brandingStore.primaryColor,
              color: inverseColor,
            }"
          >
            {{ loading ? labels.downloading : labels.download }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch, useId } from 'vue';
import { useExport } from '../../composables/useExport';
import { useLocale } from '../../composables/useLocale';
import { useFilterStore } from '../../stores/filter';
import { useBrandingStore } from '../../stores/branding';

/**
 * Reusable export dialog. Works in three scopes:
 *  - `tile`    — needs `tileSlug`, exports a single tile
 *  - `filtered` — uses the current filter store state (tiles/categories/years)
 *  - `catalog` — exports the whole tenant catalog
 */
const props = defineProps({
    open: { type: Boolean, required: true },
    scope: {
        type: String,
        required: true,
        validator: (value) => ['tile', 'filtered', 'catalog'].includes(value),
    },
    tileSlug: { type: String, default: null },
    tileTitle: { type: String, default: null },
});

const emit = defineEmits(['close']);

const brandingStore = useBrandingStore();
const filterStore = useFilterStore();
const { currentLocale } = useLocale();
const { download, tileUrl, filteredTilesUrl, catalogUrl, loading } = useExport();

// useId() matches between server and client render, a random id would not.
const dialogId = useId();
const titleId = `export-dialog-title-${dialogId}`;
const formId = `export-dialog-form-${dialogId}`;
const format = ref('json');
const formats = [
    { value: 'json', label: 'formatJson' },
    { value: 'csv', label: 'formatCsv' },
    { value: 'xlsx', label: 'formatXlsx' },
    { value: 'xml', label: 'formatXml' },
];
const localError = ref('');
const dialogRoot = ref(null);
const closeButton = ref(null);
let previouslyFocused = null;

const fieldGroups = [
    {
        key: 'tile',
        fields: ['tile.id', 'tile.slug', 'tile.title', 'tile.description', 'tile.hint', 'tile.time_granularity'],
    },
    {
        key: 'category',
        fields: ['category.labels', 'category.groups'],
    },
    {
        key: 'metric',
        fields: [
            'metric.key',
            'metric.label',
            'metric.unit',
            'metric.source',
            'metric.source_url',
            'metric.methodology',
            'metric.formula',
        ],
    },
    {
        key: 'value',
        fields: ['value.year', 'value.period_key', 'value.granularity', 'value.value'],
    },
];

const selectedFields = ref(fieldGroups.flatMap((g) => g.fields));

watch(() => props.open, (isOpen) => {
    if (isOpen) {
        format.value = 'json';
        selectedFields.value = fieldGroups.flatMap((g) => g.fields);
        localError.value = '';
        // Cache the element that had focus before the dialog opened so we
        // can restore focus on close (WCAG 2.4.3, focus order).
        previouslyFocused = typeof document !== 'undefined' ? document.activeElement : null;
        // Move focus into the dialog so keyboard users land inside the modal.
        nextTick(() => {
            closeButton.value?.focus();
        });
    } else {
        // Restore focus to the element that opened the dialog.
        if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
            previouslyFocused.focus();
        }
        previouslyFocused = null;
    }
});

onBeforeUnmount(() => {
    if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
        previouslyFocused.focus();
    }
    previouslyFocused = null;
});

/**
 * Simple focus trap: when the user tabs past the last focusable element,
 * wrap to the first, and vice versa. Keeps keyboard focus inside the modal
 * as required for `aria-modal="true"` dialogs.
 */
function onTab(event) {
    const root = dialogRoot.value;
    if (!root) return;
    const focusables = Array.from(
        root.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
    ).filter((el) => !el.hasAttribute('disabled') && el.offsetParent !== null);
    if (focusables.length === 0) return;
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement;
    if (event.shiftKey) {
        if (active === first || !root.contains(active)) {
            event.preventDefault();
            last.focus();
        }
    } else if (active === last) {
        event.preventDefault();
        first.focus();
    }
}

const translations = {
    de: {
        title: 'Daten exportieren',
        description: 'Wählen Sie Format und Felder für den Export aus.',
        format: 'Format',
        formatJson: 'JSON',
        formatCsv: 'CSV (Excel-kompatibel)',
        formatXlsx: 'Excel (.xlsx)',
        formatXml: 'XML',
        fields: 'Felder',
        download: 'Herunterladen',
        downloading: 'Wird vorbereitet …',
        cancel: 'Abbrechen',
        error: 'Der Export konnte nicht erstellt werden.',
        scopeTile: 'Kachel',
        scopeFiltered: 'Aktuell gefilterte Kacheln',
        scopeCatalog: 'Alle Kacheln',
        groups: {
            tile: 'Kachel-Metadaten',
            category: 'Kategorien',
            metric: 'Metriken',
            value: 'Werte & Jahre',
        },
    },
    en: {
        title: 'Export data',
        description: 'Pick the format and fields for your export.',
        format: 'Format',
        formatJson: 'JSON',
        formatCsv: 'CSV (Excel-friendly)',
        formatXlsx: 'Excel (.xlsx)',
        formatXml: 'XML',
        fields: 'Fields',
        download: 'Download',
        downloading: 'Preparing …',
        cancel: 'Cancel',
        error: 'The export could not be generated.',
        scopeTile: 'Tile',
        scopeFiltered: 'Currently filtered tiles',
        scopeCatalog: 'All tiles',
        groups: {
            tile: 'Tile metadata',
            category: 'Categories',
            metric: 'Metrics',
            value: 'Values & years',
        },
    },
};

const labels = computed(() => translations[currentLocale.value] || translations.de);

const scopePreview = computed(() => {
    if (props.scope === 'tile') {
        return `${labels.value.scopeTile}: ${props.tileTitle || props.tileSlug}`;
    }
    if (props.scope === 'filtered') {
        return labels.value.scopeFiltered;
    }
    // catalog scope is implicit in the "Export all tiles" trigger button —
    // keep the headline clean instead of repeating "Alle Kacheln" in parens.
    return '';
});

const titleWithScope = computed(() =>
    scopePreview.value
        ? `${labels.value.title} (${scopePreview.value})`
        : labels.value.title
);

function isGroupFullySelected(group) {
    return group.fields.every((f) => selectedFields.value.includes(f));
}

function isGroupPartiallySelected(group) {
    const count = group.fields.filter((f) => selectedFields.value.includes(f)).length;
    return count > 0 && count < group.fields.length;
}

const surfaceStyle = computed(() => ({
    backgroundColor: brandingStore.cardBackgroundColor || 'var(--card-background-color, #FFFFFF)',
}));

const textPrimaryStyle = computed(() => ({
    color: 'var(--text-primary-color, #000000)',
}));

const dividerStyle = computed(() => ({
    borderColor: 'var(--divider-color, #E5E7EB)',
}));

const inverseColor = computed(() =>
    brandingStore.textInverseColor || 'var(--text-inverse-color, #FFFFFF)'
);

// Follows the text colour, so the outline stays visible on dark card backgrounds.
const UNCHECKED_BORDER = 'var(--text-primary-color, #191919)';

// A primary colour equal to the card background would hide the selected marks, so they fall back to the text colour.
const markColor = computed(() => {
    const primary = (brandingStore.primaryColor || '').toLowerCase();
    const surface = (brandingStore.cardBackgroundColor || '#ffffff').toLowerCase();
    return primary && primary !== surface ? brandingStore.primaryColor : UNCHECKED_BORDER;
});

// On the text-coloured fallback the inverse colour may be dark, so the tick takes the card colour instead.
const markIconColor = computed(() =>
    markColor.value === UNCHECKED_BORDER ? surfaceStyle.value.backgroundColor : inverseColor.value
);

function checkboxStyle(group) {
    const active = isGroupFullySelected(group) || isGroupPartiallySelected(group);
    return active
        ? { backgroundColor: markColor.value, borderColor: markColor.value }
        : { backgroundColor: 'transparent', borderColor: UNCHECKED_BORDER };
}

function radioStyle(value) {
    return { borderColor: format.value === value ? markColor.value : UNCHECKED_BORDER };
}

function toggleGroup(group, enabled) {
    if (enabled) {
        const next = new Set(selectedFields.value);
        for (const f of group.fields) next.add(f);
        selectedFields.value = Array.from(next);
    } else {
        selectedFields.value = selectedFields.value.filter((f) => !group.fields.includes(f));
    }
}

function close() {
    emit('close');
}

async function submit() {
    localError.value = '';

    const params = {
        format: format.value,
        locale: currentLocale.value,
        fields: selectedFields.value,
    };

    let url;
    let filename;

    if (props.scope === 'tile') {
        url = tileUrl(props.tileSlug, params);
        filename = `tile-${props.tileSlug}.${format.value}`;
    } else if (props.scope === 'filtered') {
        if (filterStore.level2Filter?.key) {
            params.categories = [filterStore.level2Filter.key];
        }
        url = filteredTilesUrl(params);
        filename = `tiles.${format.value}`;
    } else {
        url = catalogUrl(params);
        filename = `catalog.${format.value}`;
    }

    try {
        await download(url, filename);
        close();
    } catch {
        localError.value = labels.value.error;
    }
}
</script>

<style scoped>
/* The native inputs are visually hidden, so the drawn mark shows the keyboard focus. */
input:focus-visible + .choice-mark {
    /* The browser's own focus ring (blue in Chrome and Safari); the second line is ignored where unsupported. */
    outline: auto 1px;
    outline: -webkit-focus-ring-color auto 1px;
    outline-offset: 2px;
}
</style>
