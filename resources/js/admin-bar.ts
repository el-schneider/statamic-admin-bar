import { createApp } from 'vue';
import adminBarCss from '../css/admin-bar.css?inline';
import AdminBar from './components/AdminBar.vue';

const PROPERTIES_STYLE_ID = 'statamic-admin-bar-properties';

/**
 * Tailwind v4 relies on CSS @property rules, which browsers only register in document scope.
 * Hoisting only @property declarations keeps all visual rules isolated inside Shadow DOM.
 */
function hoistCssProperties(css: string): void {
    if (document.getElementById(PROPERTIES_STYLE_ID)) {
        return;
    }

    const matches = css.match(/@property\s+--[a-zA-Z0-9_-]+\s*\{[^}]*\}/g);
    if (!matches || matches.length === 0) {
        return;
    }

    const style = document.createElement('style');
    style.id = PROPERTIES_STYLE_ID;
    style.textContent = matches.join('\n');
    document.head.appendChild(style);
}

function attachStyles(shadowRoot: ShadowRoot, css: string): void {
    hoistCssProperties(css);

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
    style.textContent = css;
    shadowRoot.appendChild(style);
}

export function mountAdminBar(host: HTMLElement): void {
    if (host.shadowRoot) {
        return;
    }

    // Remove the temporary pre-boot inline background so the mounted Shadow DOM owns styling.
    host.style.background = '';
    host.style.borderBottom = '';

    const shadowRoot = host.attachShadow({ mode: 'open' });
    attachStyles(shadowRoot, adminBarCss);

    const mountPoint = document.createElement('div');
    shadowRoot.appendChild(mountPoint);

    const app = createApp(AdminBar, {
        endpoint: host.dataset.endpoint ?? '/!/statamic-admin-bar',
        cookieName: host.dataset.cookie ?? 'statamic_admin_bar',
        cookieDomain: host.dataset.cookieDomain,
        height: host.dataset.height ?? '38px',
        initialDark: host.dataset.theme === 'dark',
        hostElement: host,
    });

    app.mount(mountPoint);
}

const hostEl = document.getElementById('statamic-admin-bar');

if (hostEl) {
    mountAdminBar(hostEl);
}
