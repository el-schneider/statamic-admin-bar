import { createApp } from 'vue';
import adminBarCss from '../css/admin-bar.css?inline';
import AdminBar from './components/AdminBar.vue';

const PROPERTIES_STYLE_ID = 'statamic-admin-bar-properties';
let propertiesHoisted = false;

/**
 * Tailwind v4 relies on CSS @property rules, which browsers only register in document scope.
 * Prefer document.adoptedStyleSheets (exempt from inline style-src CSP) with a nonce-aware fallback.
 */
function hoistCssProperties(css: string, nonce?: string): void {
    if (propertiesHoisted || document.getElementById(PROPERTIES_STYLE_ID)) {
        return;
    }

    const matches = css.match(/@property\s+--[a-zA-Z0-9_-]+\s*\{[^}]*\}/g);
    if (!matches || matches.length === 0) {
        return;
    }

    const propertiesCss = matches.join('\n');

    if ('adoptedStyleSheets' in document && typeof CSSStyleSheet !== 'undefined') {
        try {
            const sheet = new CSSStyleSheet();
            sheet.replaceSync(propertiesCss);
            document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet];
            propertiesHoisted = true;
            return;
        } catch {
            // Fall back to <style> element below.
        }
    }

    const style = document.createElement('style');
    style.id = PROPERTIES_STYLE_ID;
    if (nonce) {
        style.nonce = nonce;
    }
    style.textContent = propertiesCss;
    document.head.appendChild(style);
    propertiesHoisted = true;
}

function attachStyles(shadowRoot: ShadowRoot, css: string, nonce?: string): void {
    hoistCssProperties(css, nonce);

    if ('adoptedStyleSheets' in shadowRoot && typeof CSSStyleSheet !== 'undefined') {
        try {
            const sheet = new CSSStyleSheet();
            sheet.replaceSync(css);
            shadowRoot.adoptedStyleSheets = [sheet];
            return;
        } catch {
            // Fall back to <style> element below.
        }
    }

    const style = document.createElement('style');
    if (nonce) {
        style.nonce = nonce;
    }
    style.textContent = css;
    shadowRoot.appendChild(style);
}

export function mountAdminBar(host: HTMLElement): void {
    if (host.shadowRoot) {
        return;
    }

    const nonce = host.dataset.nonce;
    const shadowRoot = host.attachShadow({ mode: 'open' });
    attachStyles(shadowRoot, adminBarCss, nonce);

    const mountPoint = document.createElement('div');
    shadowRoot.appendChild(mountPoint);

    const app = createApp(AdminBar, {
        endpoint: host.dataset.endpoint ?? '/!/statamic-admin-bar',
        cookieName: host.dataset.cookie ?? 'statamic_admin_bar',
        cookieDomain: host.dataset.cookieDomain,
        height: host.dataset.height ?? '38px',
        initialDark: host.dataset.theme === 'dark',
        initialCollapsed: host.dataset.collapsed === '1',
        nonce,
        hostElement: host,
        onDestroy: () => {
            app.unmount();
            host.remove();
        },
    });

    app.mount(mountPoint);
}

const hostEl = document.getElementById('statamic-admin-bar');

if (hostEl) {
    mountAdminBar(hostEl);
}
