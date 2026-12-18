/**
 * Zero-inline-JS external boot loader for strict CSP setups (`boot_script => 'external'`).
 * Exits immediately when the visitor lacks the hint cookie.
 */
(function bootAdminBar(): void {
    const scriptEl = document.currentScript as HTMLScriptElement | null;
    if (!scriptEl) {
        return;
    }

    const src = scriptEl.dataset.src;
    const endpoint = scriptEl.dataset.endpoint;
    const cookie = scriptEl.dataset.cookie ?? 'statamic_admin_bar';
    const cookieDomain = scriptEl.dataset.cookieDomain;
    const requireCookie = scriptEl.dataset.requireCookie !== '0';
    const defaultHeight = scriptEl.dataset.height ?? '38px';
    const viteClient = scriptEl.dataset.viteClient;
    const nonce = scriptEl.dataset.nonce;

    if (!src || !endpoint) {
        return;
    }

    if (requireCookie) {
        const escaped = cookie.replace(/[.*+?^$()|[\]\\]/g, '\\$&');
        if (!new RegExp(`(?:^|;\\s*)${escaped}=1(?:;|$)`).test(document.cookie)) {
            return;
        }
    }

    if (document.getElementById('statamic-admin-bar')) {
        return;
    }

    let height = defaultHeight;
    let storedTheme: string | null = null;
    let collapsed = false;
    try {
        const savedHeight = localStorage.getItem('statamic-admin-bar-height');
        if (savedHeight && /^\d+(?:\.\d+)?px$/.test(savedHeight)) {
            height = savedHeight;
        }
        storedTheme = localStorage.getItem('statamic-admin-bar-theme');
        collapsed = localStorage.getItem('statamic-admin-bar-collapsed') === '1';
    } catch {
        // Ignore storage errors in private browsing.
    }

    const dark =
        storedTheme === 'dark' ||
        (storedTheme !== 'light' &&
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-color-scheme: dark)').matches);

    const el = document.createElement('div');
    el.id = 'statamic-admin-bar';
    el.dataset.endpoint = endpoint;
    el.dataset.cookie = cookie;
    if (cookieDomain) {
        el.dataset.cookieDomain = cookieDomain;
    }
    if (nonce) {
        el.dataset.nonce = nonce;
    }
    el.dataset.height = height;
    el.dataset.theme = dark ? 'dark' : 'light';
    if (collapsed) {
        el.dataset.collapsed = '1';
        el.style.cssText = 'position:fixed;bottom:0;right:0;z-index:99999;height:0;width:0;overflow:visible';
    } else {
        document.documentElement.style.setProperty('--admin-bar-height', height);
        el.style.cssText = `position:sticky;top:0;z-index:99999;height:${height};display:block;background:${dark ? '#09090b' : '#ffffff'};border-bottom:1px solid ${dark ? '#27272a' : '#e4e4e7'}`;
    }

    const mount = (): void => {
        if (!document.body) {
            document.addEventListener('DOMContentLoaded', mount, { once: true });
            return;
        }

        document.body.prepend(el);

        if (viteClient) {
            const vc = document.createElement('script');
            vc.type = 'module';
            if (nonce) {
                vc.nonce = nonce;
            }
            vc.src = viteClient;
            document.head.appendChild(vc);
        }

        const mod = document.createElement('script');
        mod.type = 'module';
        if (nonce) {
            mod.nonce = nonce;
        }
        mod.src = src;
        document.head.appendChild(mod);
    };

    mount();
})();
