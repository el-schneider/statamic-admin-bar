import { beforeEach, describe, expect, it } from 'vitest';
import {
    clearBarState,
    readCollapsed,
    readThemePreference,
    resolveIsDark,
    saveCollapsed,
    saveHeight,
    saveThemePreference,
} from './storage';
import { flushDeferredToasts, queueDeferredToast, useToasts } from './toast';

describe('storage helpers', () => {
    beforeEach(() => {
        localStorage.clear();
        document.documentElement.style.removeProperty('--admin-bar-height');
    });

    it('stores and clears bar height and theme preference', () => {
        saveHeight('38px');
        expect(localStorage.getItem('statamic-admin-bar-height')).toBe('38px');
        expect(document.documentElement.style.getPropertyValue('--admin-bar-height')).toBe('38px');

        saveThemePreference('dark');
        expect(readThemePreference()).toBe('dark');
        expect(resolveIsDark('dark')).toBe(true);
        expect(resolveIsDark('light')).toBe(false);

        clearBarState('statamic_admin_bar');
        expect(localStorage.getItem('statamic-admin-bar-height')).toBeNull();
        expect(document.documentElement.style.getPropertyValue('--admin-bar-height')).toBe('');
    });

    it('persists collapsed state and clears height variable when hidden', () => {
        saveHeight('38px');
        expect(readCollapsed()).toBe(false);

        saveCollapsed(true);
        expect(readCollapsed()).toBe(true);
        expect(document.documentElement.style.getPropertyValue('--admin-bar-height')).toBe('');

        saveCollapsed(false);
        expect(readCollapsed()).toBe(false);
    });

    it('queues and flushes deferred toasts safely', () => {
        const { toasts, dismissToast } = useToasts();
        for (const item of toasts.value.slice()) {
            dismissToast(item.id);
        }

        queueDeferredToast('Static cache cleared for /about', 'success');
        flushDeferredToasts();

        expect(toasts.value).toHaveLength(1);
        expect(toasts.value[0]?.description).toBe('Static cache cleared for /about');
        expect(localStorage.getItem('statamic-admin-bar-toasts')).toBeNull();
    });
});
