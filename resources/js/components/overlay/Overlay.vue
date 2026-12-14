<!--
SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG

SPDX-License-Identifier: EUPL-1.2+
-->

<template>
  <Teleport to="#teleports">
    <aside
      id="default-sidebar"
      ref="sidebar"
      tabindex="-1"
      role="dialog"
      aria-modal="true"
      :inert="!overlayStore.open"
      :aria-hidden="overlayStore.open ? undefined : 'true'"
      class="fixed z-40 w-full top-0 left-0 h-dvh transition-all"
      :style="{ backgroundColor: 'var(--overlay-background-color, rgba(0,0,0,0.4))' }"
      :class="{ 'opacity-0 !-z-[1]': !overlayStore.open }"
      :aria-label="embedTitle || (currentLocale === 'en' ? 'Tile details' : 'Kacheldetails')"
      @keydown.esc="closeOverlay"
      @click.self="closeOverlay"
    >
      <div
        ref="sidebarContainer"
        class="h-full overflow-y-auto w-full lg:w-[62%] duration-150 lg:max-w-[1192px] transition-transform top-0 right-0 absolute overscroll-contain"
        :style="{ backgroundColor: 'var(--card-background-color, #FFFFFF)' }"
        :class="[!overlayStore.open ? 'translate-x-full' : 'translate-x-0']"
        @scroll.passive="onScroll"
      >
        <div
          v-if="overlayStore.tile && overlayStore.open"
          class="h-full"
        >
          <OverlayHeader
            :tile="overlayStore.tile"
            embeddable
            @close="closeOverlay"
          />
          <OverlayEmbed
            v-if="overlayStore.view === 'embed' && embedSlug"
            :tile-slug="embedSlug"
            :tile-title="embedTitle"
          />
          <OverlayContent
            v-else
            :tile="overlayStore.tile"
            :data="overlayStore.data"
          />
        </div>
      </div>
    </aside>

    <button
      v-show="showScrollTop"
      type="button"
      aria-label="Scroll to top"
      class="to-top z-50 cursor-pointer fixed bottom-5 sm:bottom-10 right-5 sm:right-10 rounded-full shadow-arrow hover:shadow-info transition-shadow duration-200 bg-transparent border-none p-0"
      style="color: var(--accent-color, #E30613);"
      @click="scrollToTop()"
    >
      <svg
        xmlns="http://www.w3.org/2000/svg"
        width="36"
        height="36"
        viewBox="0 0 36 36"
        aria-hidden="true"
      >
        <g transform="translate(0 36) rotate(-90)">
          <circle
            cx="18"
            cy="18"
            r="18"
            fill="#fff"
          />
          <path
            d="M0,18.995,9.238,9.5,0,0"
            transform="translate(14.254 9.503)"
            fill="none"
            stroke="currentColor"
            stroke-miterlimit="10"
            stroke-width="3"
          />
        </g>
      </svg>
    </button>
  </Teleport>
</template>

<script setup>
import { computed, ref, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { useOverlayStore } from '../../stores/overlay.js';
import { useLocale } from '../../composables/useLocale';
import { resolveTileSlug } from '../../utils/tileSlug';
import OverlayHeader from './parts/Header.vue';
import OverlayContent from './parts/Content.vue';
import OverlayEmbed from './parts/Embed.vue';

const overlayStore = useOverlayStore();
const { currentLocale } = useLocale();

const embedSlug = computed(() => resolveTileSlug(overlayStore.tile, currentLocale.value));
const embedTitle = computed(() => {
    const title = overlayStore.tile?.title;
    return typeof title === 'string' ? title : title?.[currentLocale.value] || title?.de || title?.en || null;
});

const sidebar = ref(null);
const sidebarContainer = ref(null);
const showScrollTop = ref(false);

function closeOverlay() {
    if (overlayStore.open) {
        overlayStore.closeOverlay();
    }
}

function scrollToTop() {
    if (sidebarContainer.value) {
        sidebarContainer.value.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }
}

function onScroll(e) {
    const offset = 100;
    const scrollTop = e.target.scrollTop;
    showScrollTop.value = scrollTop >= offset;
}

// Focus handling
let previousActiveElement = null;
let anchorClickHandler = null;
let focusTrapHandler = null;

/**
 * Get all focusable elements within the overlay container
 */
function getFocusableElements() {
    if (!sidebarContainer.value) return [];
    
    const selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    return Array.from(sidebarContainer.value.querySelectorAll(selector)).filter(
        (el) => {
            // Filter out elements that are not visible
            const style = window.getComputedStyle(el);
            return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0';
        }
    );
}

/**
 * Focus trap handler - keeps Tab navigation within the overlay
 */
function handleFocusTrap(e) {
    // Only trap focus when overlay is open
    if (!overlayStore.open || e.key !== 'Tab') return;
    
    const focusableElements = getFocusableElements();
    if (focusableElements.length === 0) return;
    
    const firstElement = focusableElements[0];
    const lastElement = focusableElements[focusableElements.length - 1];
    const active = document.activeElement;
    // A jump-mark target (tabindex="-1") can hold focus beyond the first or last tabbable element.
    const position = (el) => active.compareDocumentPosition(el);
    const nothingBefore = active === firstElement
        || (position(firstElement) & Node.DOCUMENT_POSITION_FOLLOWING && !(position(firstElement) & Node.DOCUMENT_POSITION_CONTAINED_BY));
    const nothingAfter = active === lastElement || position(lastElement) & Node.DOCUMENT_POSITION_PRECEDING;
    const inside = sidebarContainer.value.contains(active);

    // If Shift+Tab is pressed on the first element, move focus to the last element
    if (e.shiftKey && inside && nothingBefore) {
        e.preventDefault();
        lastElement.focus();
    }
    // If Tab is pressed on the last element, move focus to the first element
    else if (!e.shiftKey && inside && nothingAfter) {
        e.preventDefault();
        firstElement.focus();
    }
}

onMounted(() => {
    if (overlayStore.open && sidebar.value) {
        previousActiveElement = document.activeElement;
        sidebar.value.focus();
    }
    
    // Setup smooth scroll for anchor links
    setupSmoothScroll();
    
    // Setup focus trap - handler checks overlayStore.open internally
    focusTrapHandler = handleFocusTrap;
    document.addEventListener('keydown', focusTrapHandler);
});

function setupSmoothScroll() {
    // Handle anchor link clicks for smooth scrolling
    anchorClickHandler = (e) => {
        // Jump marks in the header scroll and move focus themselves.
        if (e.defaultPrevented) return;
        const anchor = e.target.closest('a[href^="#"]');
        if (anchor && anchor.getAttribute('href').startsWith('#')) {
            const targetId = anchor.getAttribute('href').substring(1);
            const targetElement = document.getElementById(targetId);
            if (targetElement && sidebarContainer.value) {
                e.preventDefault();
                const containerRect = sidebarContainer.value.getBoundingClientRect();
                const targetRect = targetElement.getBoundingClientRect();
                const scrollTop = sidebarContainer.value.scrollTop + (targetRect.top - containerRect.top) - 20; // 20px offset
                sidebarContainer.value.scrollTo({
                    top: scrollTop,
                    behavior: 'smooth',
                });
                // Keyboard focus follows the view, so the next Tab continues at the target.
                if (!targetElement.hasAttribute('tabindex')) targetElement.setAttribute('tabindex', '-1');
                targetElement.focus({ preventScroll: true });
            }
        }
    };
    
    // Use event delegation on the sidebar container
    nextTick(() => {
        if (sidebarContainer.value) {
            sidebarContainer.value.addEventListener('click', anchorClickHandler);
        }
    });
}

onBeforeUnmount(() => {
    // Clean up event listeners
    if (anchorClickHandler && sidebarContainer.value) {
        sidebarContainer.value.removeEventListener('click', anchorClickHandler);
    }
    if (focusTrapHandler) {
        document.removeEventListener('keydown', focusTrapHandler);
    }
    
    // Restore focus only if overlay is still open when component is destroyed
    // (normal close already handles focus restoration in the watch handler)
    if (overlayStore.open && previousActiveElement) {
        previousActiveElement.focus();
        previousActiveElement = null;
    }
});

watch(
    () => overlayStore.open,
    (isOpen) => {
        if (isOpen) {
            previousActiveElement = document.activeElement;
            // Wait for content to render, then focus first focusable element
            nextTick(() => {
                setTimeout(() => {
                    const focusableElements = getFocusableElements();
                    if (focusableElements.length > 0) {
                        // Focus first focusable element (usually the close button)
                        focusableElements[0].focus();
                    } else if (sidebar.value) {
                        // Fallback to sidebar if no focusable elements found
                        sidebar.value.focus();
                    }
                }, 100);
            });
        } else {
            // Restore focus to previous element
            if (previousActiveElement) {
                previousActiveElement.focus();
                previousActiveElement = null;
            }
        }
    }
);
</script>


