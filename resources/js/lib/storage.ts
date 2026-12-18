import type { ThemePreference } from '@/types';

const THEME_KEY = 'statamic-admin-bar-theme';
const COLLAPSED_KEY = 'statamic-admin-bar-collapsed';
const DIR_KEY = 'statamic-admin-bar-dir';
const SHOW_LABEL_KEY = 'statamic-admin-bar-show-label';

export function readStorage(key: string): string | null {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
}

export function writeStorage(key: string, value: string): void {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Ignore storage errors in private mode or sandboxed iframes.
    }
}

export function removeStorage(key: string): void {
    try {
        localStorage.removeItem(key);
    } catch {
        // Ignore storage errors.
    }
}

export function saveHeight(height: string): void {
    if (!/^\d+(?:\.\d+)?px$/.test(height)) {
        return;
    }

    document.documentElement.style.setProperty('--admin-bar-height', height);
}

export function clearBarState(cookieName: string, cookieDomain?: string): void {
    document.documentElement.style.removeProperty('--admin-bar-height');

    const secureAttr = window.location.protocol === 'https:' ? '; Secure' : '';
    const base = `${encodeURIComponent(cookieName)}=; path=/; max-age=0; SameSite=Lax${secureAttr}`;
    document.cookie = base;

    if (cookieDomain) {
        document.cookie = `${base}; domain=${cookieDomain}`;
    }
}

export function resolveIsDark(theme: ThemePreference | null): boolean {
    if (theme === 'dark') {
        return true;
    }

    if (theme === 'light') {
        return false;
    }

    return typeof window.matchMedia === 'function' && window.matchMedia('(prefers-color-scheme: dark)').matches;
}

export function saveThemePreference(theme: ThemePreference): void {
    writeStorage(THEME_KEY, theme);
}

export function readThemePreference(): ThemePreference {
    const stored = readStorage(THEME_KEY);

    if (stored === 'light' || stored === 'dark' || stored === 'system') {
        return stored;
    }

    return 'system';
}

export function readCollapsed(): boolean {
    return readStorage(COLLAPSED_KEY) === '1';
}

export function saveCollapsed(collapsed: boolean): void {
    if (collapsed) {
        writeStorage(COLLAPSED_KEY, '1');
        document.documentElement.style.removeProperty('--admin-bar-height');
    } else {
        removeStorage(COLLAPSED_KEY);
    }
}

export function saveCollapsedMeta(dir: 'ltr' | 'rtl', showBarLabel: string): void {
    writeStorage(DIR_KEY, dir);
    writeStorage(SHOW_LABEL_KEY, showBarLabel);
}

export function readCollapsedDir(): 'ltr' | 'rtl' {
    return readStorage(DIR_KEY) === 'rtl' ? 'rtl' : 'ltr';
}

export function readShowBarLabel(): string {
    return readStorage(SHOW_LABEL_KEY) || 'Show admin bar';
}
