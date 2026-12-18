<template>
    <div v-if="!dismissed" :class="['ab-root', isDark ? 'ab-dark' : '']">
        <!-- Unauthorized / Session Expired Banner -->
        <div
            v-if="unauthorized"
            role="status"
            class="flex items-center justify-center gap-2 border-b border-ab-border bg-ab-bg px-3 text-sm text-ab-fg"
            :style="{ height }"
        >
            <span>{{ unauthorizedText }}</span>
            <a :href="loginUrl" class="font-medium text-ab-fg underline underline-offset-2 hover:opacity-80">
                {{ loginLabel }}
            </a>
            <button
                type="button"
                :title="dismissLabel"
                :aria-label="dismissLabel"
                class="ml-2 inline-flex h-[22px] w-[22px] cursor-pointer items-center justify-center rounded-sm text-ab-muted transition-colors hover:bg-ab-surface-hover hover:text-ab-fg"
                @click="handleDismiss"
            >
                <BarIcon name="x" size="xs" />
            </button>
        </div>

        <!-- Loaded Admin Bar -->
        <MenubarRoot
            v-else-if="data"
            class="flex w-full items-center gap-1 border-b border-ab-border bg-ab-bg px-2 text-ab-fg"
            :style="{ height }"
        >
            <!-- Start Section -->
            <div class="flex min-w-0 items-center gap-1">
                <BarItem
                    v-for="item in data.items.start"
                    :key="item.id"
                    :item="item"
                    :busy-id="busyActionId"
                    @action="runAction"
                />
            </div>

            <!-- End Section -->
            <div class="ml-auto flex shrink-0 items-center gap-1.5">
                <EntryActions v-if="data.entry" :entry="data.entry" :labels="data.labels" />

                <CacheMenu v-if="data.cache" :cache="data.cache" :labels="data.labels" />

                <BarItem
                    v-for="item in data.items.end"
                    :key="item.id"
                    :item="item"
                    :busy-id="busyActionId"
                    @action="runAction"
                />

                <UserMenu v-if="data.user" :user="data.user" :labels="data.labels" />
            </div>
        </MenubarRoot>

        <!-- Shadow-scoped portal container for Reka UI menus & popovers -->
        <div ref="portalTarget" />

        <!-- Toast Notifications -->
        <div
            v-if="toasts.length > 0"
            aria-live="polite"
            class="fixed right-3 bottom-3 z-[100001] flex max-w-[340px] flex-col gap-2"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="[
                    'flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm shadow-lg',
                    toast.variant === 'error'
                        ? 'border-ab-danger-fg/30 bg-ab-danger-bg text-ab-danger-fg'
                        : 'border-ab-border bg-ab-surface text-ab-fg',
                ]"
            >
                <span>{{ toast.description }}</span>
                <button
                    type="button"
                    class="inline-flex h-[20px] w-[20px] shrink-0 cursor-pointer items-center justify-center rounded-sm text-ab-muted hover:text-ab-fg"
                    @click="dismissToast(toast.id)"
                >
                    <BarIcon name="x" size="xs" />
                </button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { HttpError, requestJson, setCsrfToken } from '@/lib/http';
import { PORTAL_TARGET_KEY } from '@/lib/portal';
import { clearBarState, readThemePreference, resolveIsDark, saveHeight, saveThemePreference } from '@/lib/storage';
import { useToasts } from '@/lib/toast';
import type { ActionBarItem, ActionResponse, AdminBarPayload, ThemePreference, UnauthorizedPayload } from '@/types';
import { MenubarRoot } from 'reka-ui';
import { onBeforeUnmount, onMounted, provide, ref } from 'vue';
import BarIcon from './BarIcon.vue';
import BarItem from './BarItem.vue';
import CacheMenu from './CacheMenu.vue';
import EntryActions from './EntryActions.vue';
import UserMenu from './UserMenu.vue';

const props = defineProps<{
    endpoint: string;
    cookieName: string;
    cookieDomain?: string;
    height: string;
    initialDark: boolean;
    hostElement: HTMLElement;
}>();

const portalTarget = ref<HTMLElement>();
provide(PORTAL_TARGET_KEY, portalTarget);

const data = ref<AdminBarPayload | null>(null);
const unauthorized = ref(false);
const dismissed = ref(false);
const loginUrl = ref('/cp/auth/login');
const unauthorizedText = ref('You are no longer logged in.');
const loginLabel = ref('Log in');
const dismissLabel = ref('Dismiss');
const busyActionId = ref<string | null>(null);
const themePref = ref<ThemePreference>(readThemePreference());
const isDark = ref(props.initialDark);

const { toasts, pushToast, dismissToast, queueDeferredToast, flushDeferredToasts } = useToasts();

let mediaQuery: MediaQueryList | null = null;

function syncTheme(): void {
    isDark.value = resolveIsDark(themePref.value);
    props.hostElement.dataset.theme = isDark.value ? 'dark' : 'light';
}

function handleDismiss(): void {
    dismissed.value = true;
    clearBarState(props.cookieName, props.cookieDomain);
    props.hostElement.remove();
}

async function runAction(item: ActionBarItem): Promise<void> {
    if (busyActionId.value !== null) {
        return;
    }

    if (item.confirm && !window.confirm(item.confirm)) {
        return;
    }

    busyActionId.value = item.id;
    try {
        const currentUrl = window.location.href.split('#')[0];
        const response = await requestJson<ActionResponse>(item.url, {
            method: item.method,
            body: { url: currentUrl },
        });

        const shouldReload = response.reload ?? Boolean(item.reload);

        if (shouldReload) {
            if (response.message) {
                queueDeferredToast(response.message, 'success');
            }
            window.location.reload();
            return;
        }

        if (response.message) {
            pushToast(response.message, 'success');
        }
    } catch {
        pushToast('Action failed.', 'error');
    } finally {
        busyActionId.value = null;
    }
}

onMounted(async () => {
    flushDeferredToasts();

    if (typeof window.matchMedia === 'function') {
        mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQuery.addEventListener('change', syncTheme);
    }

    props.hostElement.setAttribute('data-admin-bar-state', 'loading');

    try {
        const currentUrl = window.location.href.split('#')[0];
        const separator = props.endpoint.includes('?') ? '&' : '?';
        const response = await requestJson<AdminBarPayload>(
            `${props.endpoint}${separator}url=${encodeURIComponent(currentUrl)}`,
        );

        data.value = response;
        setCsrfToken(response.csrf_token);
        saveHeight(props.height);

        if (response.user?.preferences.theme) {
            themePref.value = response.user.preferences.theme;
            saveThemePreference(response.user.preferences.theme);
            syncTheme();
        }

        props.hostElement.setAttribute('data-admin-bar-state', 'loaded');
    } catch (error: unknown) {
        if (error instanceof HttpError && error.status === 403) {
            const payload = error.data as UnauthorizedPayload | null;
            unauthorized.value = true;
            if (payload?.login) {
                loginUrl.value = payload.login;
            }
            if (payload?.labels?.session_expired) {
                unauthorizedText.value = payload.labels.session_expired;
            }
            if (payload?.labels?.login) {
                loginLabel.value = payload.labels.login;
            }
            if (payload?.labels?.dismiss) {
                dismissLabel.value = payload.labels.dismiss;
            }
            syncTheme();
            props.hostElement.setAttribute('data-admin-bar-state', 'unauthorized');
            return;
        }

        props.hostElement.setAttribute('data-admin-bar-state', 'error');
        props.hostElement.style.display = 'none';
        document.documentElement.style.removeProperty('--admin-bar-height');
    }
});

onBeforeUnmount(() => {
    mediaQuery?.removeEventListener('change', syncTheme);
});
</script>
