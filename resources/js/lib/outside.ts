import type { ComponentPublicInstance, Ref } from 'vue';

type ElementTarget = HTMLElement | ComponentPublicInstance | null | undefined;
type ElementSource = Ref<ElementTarget> | (() => ElementTarget);

function resolveElement(source?: ElementSource): HTMLElement | null {
    if (!source) {
        return null;
    }

    const target = typeof source === 'function' ? source() : source.value;
    if (!target) {
        return null;
    }

    if (target instanceof HTMLElement) {
        return target;
    }

    return target.$el instanceof HTMLElement ? target.$el : null;
}

/**
 * Shadow DOM retargets document-level pointerdown/focusin events to the host element and hides
 * shadow-scoped `[data-dismissable-layer]` nodes from `document.querySelectorAll()`.
 *
 * Without this guard, Reka UI misclassifies two valid interactions as outside dismissals:
 * 1. Re-clicking an open trigger closes then immediately re-opens the menu/popover.
 * 2. Clicking or focusing inside a child layer (such as a submenu) causes the parent layer
 *    to unmount the entire menu before `click` can fire.
 *
 * Checking `composedPath()` against the shadow root restores Reka's intended layer semantics.
 */
export function preventShadowOutsideDismiss(triggerSource?: ElementSource, contentSource?: ElementSource) {
    return (event: { detail: { originalEvent: Event }; preventDefault: () => void }): void => {
        const path = event.detail.originalEvent.composedPath();

        const triggerEl = resolveElement(triggerSource);
        if (triggerEl && path.includes(triggerEl)) {
            event.preventDefault();
            return;
        }

        const realTarget = path[0];
        if (!(realTarget instanceof Element)) {
            return;
        }

        const targetLayer = realTarget.closest('[data-dismissable-layer]');
        if (!targetLayer) {
            return;
        }

        const contentEl = resolveElement(contentSource);
        if (!contentEl) {
            return;
        }

        const ownLayer = contentEl.matches('[data-dismissable-layer]')
            ? contentEl
            : contentEl.querySelector('[data-dismissable-layer]');

        if (!ownLayer) {
            return;
        }

        if (ownLayer === targetLayer || ownLayer.contains(targetLayer)) {
            event.preventDefault();
            return;
        }

        const root = ownLayer.getRootNode();
        if (root instanceof ShadowRoot || root instanceof Document) {
            const layers = Array.from(root.querySelectorAll('[data-dismissable-layer]'));
            const ownIndex = layers.indexOf(ownLayer);
            const targetIndex = layers.indexOf(targetLayer);
            if (ownIndex !== -1 && targetIndex > ownIndex) {
                event.preventDefault();
            }
        }
    };
}
