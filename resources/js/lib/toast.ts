import { ref } from 'vue';
import { readStorage, removeStorage, writeStorage } from './storage';

const DEFERRED_KEY = 'statamic-admin-bar-toasts';

export interface ToastMessage {
    id: number;
    description: string;
    variant: 'success' | 'error' | 'info';
}

const toasts = ref<ToastMessage[]>([]);
let nextId = 1;

export function pushToast(description: string, variant: ToastMessage['variant'] = 'success'): void {
    if (!description) {
        return;
    }

    const id = nextId++;
    toasts.value.push({ id, description, variant });

    window.setTimeout(() => {
        dismissToast(id);
    }, 4500);
}

export function dismissToast(id: number): void {
    toasts.value = toasts.value.filter((item) => item.id !== id);
}

export function queueDeferredToast(description: string, variant: ToastMessage['variant'] = 'success'): void {
    if (!description) {
        return;
    }

    const stored = readStorage(DEFERRED_KEY);
    let items: Array<{ description: string; variant: ToastMessage['variant'] }> = [];

    if (stored) {
        try {
            const parsed: unknown = JSON.parse(stored);
            if (Array.isArray(parsed)) {
                items = parsed as Array<{ description: string; variant: ToastMessage['variant'] }>;
            }
        } catch {
            items = [];
        }
    }

    items.push({ description, variant });
    writeStorage(DEFERRED_KEY, JSON.stringify(items));
}

export function flushDeferredToasts(): void {
    const stored = readStorage(DEFERRED_KEY);

    if (!stored) {
        return;
    }

    removeStorage(DEFERRED_KEY);

    try {
        const parsed: unknown = JSON.parse(stored);
        if (!Array.isArray(parsed)) {
            return;
        }

        for (const item of parsed) {
            if (
                item &&
                typeof item === 'object' &&
                typeof (item as { description?: unknown }).description === 'string'
            ) {
                const candidate = item as { description: string; variant?: ToastMessage['variant'] };
                pushToast(candidate.description, candidate.variant ?? 'success');
            }
        }
    } catch {
        // Ignore malformed toast state.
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
