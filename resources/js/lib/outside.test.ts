import { describe, expect, it } from 'vitest';
import { ref } from 'vue';
import { preventShadowOutsideDismiss } from './outside';

function makeOutsideEvent(path: EventTarget[]) {
    let prevented = false;

    return {
        detail: {
            originalEvent: {
                composedPath: () => path,
            } as unknown as Event,
        },
        preventDefault: () => {
            prevented = true;
        },
        get defaultPrevented() {
            return prevented;
        },
    };
}

describe('preventShadowOutsideDismiss', () => {
    it('prevents dismissal for own trigger and descendant shadow layers, but allows sibling triggers and host clicks', () => {
        const host = document.createElement('div');
        document.body.appendChild(host);
        const shadow = host.attachShadow({ mode: 'open' });

        const ownTrigger = document.createElement('button');
        const otherTrigger = document.createElement('button');

        const parentLayer = document.createElement('div');
        parentLayer.setAttribute('data-dismissable-layer', '');
        const parentItem = document.createElement('a');
        parentLayer.appendChild(parentItem);

        const submenuLayer = document.createElement('div');
        submenuLayer.setAttribute('data-dismissable-layer', '');
        const submenuLink = document.createElement('a');
        const submenuSpan = document.createElement('span');
        submenuLink.appendChild(submenuSpan);
        submenuLayer.appendChild(submenuLink);

        shadow.append(ownTrigger, otherTrigger, parentLayer, submenuLayer);

        const handler = preventShadowOutsideDismiss(ref(ownTrigger), ref(parentLayer));

        // 1. Re-clicking own trigger -> prevented
        const triggerEvent = makeOutsideEvent([ownTrigger, shadow, host, document.body]);
        handler(triggerEvent);
        expect(triggerEvent.defaultPrevented).toBe(true);

        // 2. Clicking inside child submenu layer -> prevented
        const submenuEvent = makeOutsideEvent([submenuSpan, submenuLink, submenuLayer, shadow, host, document.body]);
        handler(submenuEvent);
        expect(submenuEvent.defaultPrevented).toBe(true);

        // 3. Clicking a sibling top-level trigger -> NOT prevented (allows switching menus)
        const siblingEvent = makeOutsideEvent([otherTrigger, shadow, host, document.body]);
        handler(siblingEvent);
        expect(siblingEvent.defaultPrevented).toBe(false);

        // 4. Clicking on host page -> NOT prevented (dismisses menu)
        const hostEvent = makeOutsideEvent([document.body, document.documentElement]);
        handler(hostEvent);
        expect(hostEvent.defaultPrevented).toBe(false);

        host.remove();
    });
});
