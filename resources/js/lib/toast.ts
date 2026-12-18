import { ref } from 'vue';
import { readStorage, removeStorage, writeStorage } from './storage';

const DEFERRED_KEY = 'statamic-admin-bar-toasts';

export type ToastVariant = 'success' | 'error';

export interface ToastMessage {
    id: number;
    description: string;
    variant: ToastVariant;
}

interface StoredToast {
    description: string;
    variant: ToastVariant;
}

const toasts = ref<ToastMessage[]>([]);
const timers = new Map<number, number>();
let nextId = 1;

function readDeferredToasts(): StoredToast[] {
    const stored = readStorage(DEFERRED_KEY);
    if (!stored) {
        return [];
    }

    try {
        const parsed: unknown = JSON.parse(stored);
        if (!Array.isArray(parsed)) {
            return [];
        }

        const valid: StoredToast[] = [];
        for (const item of parsed) {
            if (
                item &&
                typeof item === 'object' &&
                typeof (item as { description?: unknown }).description === 'string'
            ) {
                const candidate = item as { description: string; variant?: unknown };
                valid.push({
                    description: candidate.description,
                    variant: candidate.variant === 'error' ? 'error' : 'success',
                });
            }
        }

        return valid;
    } catch {
        return [];
    }
}

export function pushToast(description: string, variant: ToastVariant = 'success'): void {
    if (!description) {
        return;
    }

    const id = nextId++;
    toasts.value.push({ id, description, variant });

    const timer = window.setTimeout(() => {
        dismissToast(id);
    }, 4500);
    timers.set(id, timer);
}

export function dismissToast(id: number): void {
    const timer = timers.get(id);
    if (timer !== undefined) {
        window.clearTimeout(timer);
        timers.delete(id);
    }

    toasts.value = toasts.value.filter((item) => item.id !== id);
}

export function queueDeferredToast(description: string, variant: ToastVariant = 'success'): void {
    if (!description) {
        return;
    }

    const items = readDeferredToasts();
    items.push({ description, variant });
    writeStorage(DEFERRED_KEY, JSON.stringify(items));
}

export function flushDeferredToasts(): void {
    const items = readDeferredToasts();
    removeStorage(DEFERRED_KEY);

    for (const item of items) {
        pushToast(item.description, item.variant);
    }
}

export function useToasts() {
    return {
        toasts,
        pushToast,
        dismissToast,
        queueDeferredToast,
        flushDeferredToasts,
    };
}
