import type { ComponentPublicInstance, Ref } from 'vue';

type TriggerRef = Ref<HTMLElement | ComponentPublicInstance | null | undefined>;

function resolveElement(target: HTMLElement | ComponentPublicInstance | null | undefined): HTMLElement | null {
    if (!target) {
        return null;
    }

    if (target instanceof HTMLElement) {
        return target;
    }

    return target.$el instanceof HTMLElement ? target.$el : null;
}

/**
 * Shadow DOM retargets document-level pointerdown events to the host element, which causes
 * Reka's DismissableLayer to misclassify clicks on an open trigger as outside clicks.
 * Checking composedPath() prevents the close-then-immediately-reopen flicker.
 */
export function preventTriggerOutsideDismiss(triggerRef: TriggerRef) {
    return (event: { detail: { originalEvent: Event }; preventDefault: () => void }): void => {
        const triggerEl = resolveElement(triggerRef.value);
        if (!triggerEl) {
            return;
        }

        const path = event.detail.originalEvent.composedPath();
        if (path.includes(triggerEl)) {
            event.preventDefault();
        }
    };
}
