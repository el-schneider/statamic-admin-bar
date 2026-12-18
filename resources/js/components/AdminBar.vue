<template>
    <ConfigProvider :teleport-to="portalTarget" :scroll-body="false" :dir="dir" :nonce="nonce">
        <div :dir="dir" :class="['ab-root', isDark ? 'ab-dark' : '']">
            <!-- Collapsed Restore Toggle (anchored in the exact top-end spot of the hide button) -->
            <button
                v-if="collapsed"
                type="button"
                :title="`${showBarLabel} (Alt+Shift+A)`"
                :aria-label="showBarLabel"
                class="fixed top-[5px] end-1.5 z-20 inline-flex h-[22px] w-[22px] cursor-pointer items-center justify-center rounded-sm border border-ab-border bg-ab-bg text-ab-fg opacity-45 shadow-sm transition-opacity hover:opacity-100 focus-visible:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
                @click="toggleCollapsed(false)"
            >
                <BarIcon name="panel-top-open" />
            </button>

            <!-- Unauthorized / Session Expired Banner -->
            <div
                v-else-if="unauthorized"
                role="status"
                class="flex items-center justify-center gap-2 border-b border-ab-border bg-ab-bg px-3 text-sm text-ab-fg"
                :style="{ height }"
            >
                <span>{{ unauthorized.message }}</span>
                <a
                    :href="unauthorized.loginUrl"
                    class="rounded-sm font-medium text-ab-fg underline underline-offset-2 hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
                >
                    {{ unauthorized.loginLabel }}
                </a>
                <button
                    type="button"
                    :title="unauthorized.dismissLabel"
                    :aria-label="unauthorized.dismissLabel"
                    class="ms-2 inline-flex h-[22px] w-[22px] cursor-pointer items-center justify-center rounded-sm text-ab-muted transition-colors hover:bg-ab-surface-hover hover:text-ab-fg focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
                    @click="handleDismiss"
                >
                    <BarIcon name="x" size="xs" />
                </button>
            </div>

            <!-- Loaded Admin Bar -->
            <nav
                v-else-if="data"
                :aria-label="data.labels.admin_bar"
                class="flex w-full items-center gap-0.5 border-b border-ab-border bg-ab-bg px-1.5 text-ab-fg"
                :style="{ height }"
            >
                <!-- Start Section -->
                <div class="flex min-w-0 items-center gap-0.5 overflow-x-auto">
                    <template v-for="(item, index) in data.items.start" :key="item.id">
                        <BarItem :item="item" :busy-id="busyActionId" align="start" @action="runAction" />
                        <span
                            v-if="item.id === 'home' && index < data.items.start.length - 1"
                            class="mx-1 h-[14px] w-px shrink-0 bg-ab-border"
                            aria-hidden="true"
                        />
                    </template>
                </div>

                <!-- End Section: Page | Cache | Meta | Account & Bar -->
                <div class="ms-auto flex shrink-0 items-center gap-1">
                    <EntryActions v-if="data.entry" :entry="data.entry" :labels="data.labels" />

                    <span v-if="data.entry" class="mx-1 h-[14px] w-px shrink-0 bg-ab-border" aria-hidden="true" />

                    <CacheMenu v-if="data.cache" :cache="data.cache" :labels="data.labels" />

                    <span v-if="data.cache" class="mx-1 h-[14px] w-px shrink-0 bg-ab-border" aria-hidden="true" />

                    <div v-if="data.items.end.length > 0" class="flex items-center gap-1">
                        <BarItem
                            v-for="item in data.items.end"
                            :key="item.id"
                            :item="item"
                            :busy-id="busyActionId"
                            align="end"
                            @action="runAction"
                        />
                    </div>

                    <span
                        v-if="data.items.end.length > 0"
                        class="mx-1 h-[14px] w-px shrink-0 bg-ab-border"
                        aria-hidden="true"
                    />

                    <div class="flex items-center gap-0.5">
                        <UserMenu v-if="data.user" :user="data.user" :labels="data.labels" />

                        <button
                            type="button"
                            :title="`${data.labels.hide_bar} (Alt+Shift+A)`"
                            :aria-label="data.labels.hide_bar"
                            class="ab-trigger w-[22px] justify-center px-0 text-ab-muted hover:text-ab-fg"
                            @click="toggleCollapsed(true)"
                        >
                            <BarIcon name="panel-top-close" />
                        </button>
                    </div>
                </div>
            </nav>

            <!-- Loading Placeholder (prevents transparent flash while fetching data) -->
            <div v-else class="w-full border-b border-ab-border bg-ab-bg" :style="{ height }" aria-hidden="true" />

            <!-- Shadow-scoped portal container for Reka UI menus & popovers -->
            <div ref="portalTarget" />

            <!-- Toast Notifications -->
            <div
                v-if="toasts.length > 0 && !collapsed"
                class="fixed end-3 bottom-3 z-20 flex max-w-[340px] flex-col gap-2"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    :role="toast.variant === 'error' ? 'alert' : 'status'"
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
                        :title="data?.labels.dismiss ?? unauthorized?.dismissLabel ?? 'Dismiss'"
                        :aria-label="data?.labels.dismiss ?? unauthorized?.dismissLabel ?? 'Dismiss'"
                        :class="[
                            'inline-flex h-[22px] w-[22px] shrink-0 cursor-pointer items-center justify-center rounded-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent',
                            toast.variant === 'error'
                                ? 'text-ab-danger-fg/70 hover:bg-ab-danger-bg-hover hover:text-ab-danger-fg'
                                : 'text-ab-muted hover:bg-ab-surface-hover hover:text-ab-fg',
                        ]"
                        @click="dismissToast(toast.id)"
                    >
                        <BarIcon name="x" size="xs" />
                    </button>
                </div>
            </div>
        </div>
    </ConfigProvider>
</template>

<script setup lang="ts">
import { currentPageUrl, extractErrorMessage, HttpError, requestJson, setCsrfToken } from '@/lib/http';
import {
    clearBarState,
    readCollapsedDir,
    readShowBarLabel,
    readThemePreference,
    resolveIsDark,
    saveCollapsed,
    saveCollapsedMeta,
    saveHeight,
    saveThemePreference,
} from '@/lib/storage';
import { useToasts } from '@/lib/toast';
import type { ActionBarItem, ActionResponse, AdminBarPayload, ThemePreference, UnauthorizedPayload } from '@/types';
import { ConfigProvider } from 'reka-ui';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import BarIcon from './BarIcon.vue';
import BarItem from './BarItem.vue';
import CacheMenu from './CacheMenu.vue';
import EntryActions from './EntryActions.vue';
import UserMenu from './UserMenu.vue';

interface UnauthorizedState {
    message: string;
    loginUrl: string;
    loginLabel: string;
    dismissLabel: string;
}

const props = defineProps<{
    endpoint: string;
    cookieName: string;
    cookieDomain?: string;
    height: string;
    initialDark: boolean;
    initialCollapsed: boolean;
    nonce?: string;
    hostElement: HTMLElement;
    onDestroy: () => void;
}>();

const portalTarget = ref<HTMLElement>();
const data = ref<AdminBarPayload | null>(null);
const unauthorized = ref<UnauthorizedState | null>(null);
const collapsed = ref(props.initialCollapsed);
const busyActionId = ref<string | null>(null);
const themePref = ref<ThemePreference>(readThemePreference());
const isDark = ref(props.initialDark);

const dir = computed<'ltr' | 'rtl'>(() => data.value?.dir ?? readCollapsedDir());
const showBarLabel = computed(() => data.value?.labels.show_bar ?? readShowBarLabel());

const { toasts, pushToast, dismissToast, queueDeferredToast, flushDeferredToasts } = useToasts();

let mediaQuery: MediaQueryList | null = null;
let abortController: AbortController | null = null;
let hasLoaded = false;

function applyHostGeometry(isCollapsed: boolean): void {
    props.hostElement.style.background = '';
    props.hostElement.style.borderBottom = '';

    if (isCollapsed) {
        props.hostElement.dataset.collapsed = '1';
        props.hostElement.style.cssText =
            'position:fixed;top:0;inset-inline-end:0;z-index:99999;height:0;width:0;overflow:visible';
        document.documentElement.style.removeProperty('--admin-bar-height');
    } else {
        delete props.hostElement.dataset.collapsed;
        props.hostElement.style.cssText = `position:sticky;top:0;z-index:99999;height:${props.height};display:block`;
        saveHeight(props.height);
    }
}

function syncTheme(): void {
    isDark.value = resolveIsDark(themePref.value);
    props.hostElement.dataset.theme = isDark.value ? 'dark' : 'light';
}

function toggleCollapsed(nextCollapsed: boolean): void {
    collapsed.value = nextCollapsed;
    saveCollapsed(nextCollapsed);
    applyHostGeometry(nextCollapsed);

    if (!nextCollapsed && !hasLoaded) {
        void loadBarData();
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.altKey && event.shiftKey && event.code === 'KeyA') {
        event.preventDefault();
        toggleCollapsed(!collapsed.value);
    }
}

function handleDismiss(): void {
    clearBarState(props.cookieName, props.cookieDomain);
    props.onDestroy();
}

async function runAction(item: ActionBarItem): Promise<void> {
    if (busyActionId.value !== null) {
        return;
    }

    if (item.confirm && !window.confirm(item.confirm)) {
        return;
    }

    busyActionId.value = item.id;
    let reloading = false;

    try {
        const { data: response } = await requestJson<ActionResponse>(item.url, {
            method: item.method,
            body: { url: currentPageUrl() },
        });

        const shouldReload = response?.reload ?? Boolean(item.reload);

        if (shouldReload) {
            reloading = true;
            if (response?.message) {
                queueDeferredToast(response.message, 'success');
            }
            window.location.reload();
            return;
        }

        if (response?.message) {
            pushToast(response.message, 'success');
        }
    } catch (error: unknown) {
        const fallback = data.value?.labels.action_failed ?? 'Action failed';
        pushToast(extractErrorMessage(error, fallback), 'error');
    } finally {
        if (!reloading) {
            busyActionId.value = null;
        }
    }
}

async function loadBarData(): Promise<void> {
    if (hasLoaded) {
        return;
    }

    hasLoaded = true;
    props.hostElement.setAttribute('data-admin-bar-state', 'loading');
    abortController = new AbortController();

    try {
        const separator = props.endpoint.includes('?') ? '&' : '?';
        const { status, data: response } = await requestJson<AdminBarPayload>(
            `${props.endpoint}${separator}url=${encodeURIComponent(currentPageUrl())}`,
            { signal: abortController.signal },
        );

        if (status === 204 || !response) {
            clearBarState(props.cookieName, props.cookieDomain);
            props.onDestroy();
            return;
        }

        data.value = response;
        saveCollapsedMeta(response.dir, response.labels.show_bar);
        setCsrfToken(response.csrf_token);
        if (!collapsed.value) {
            applyHostGeometry(false);
        }

        if (response.user?.preferences.theme) {
            themePref.value = response.user.preferences.theme;
            saveThemePreference(response.user.preferences.theme);
            syncTheme();
        }

        props.hostElement.setAttribute('data-admin-bar-state', 'loaded');
    } catch (error: unknown) {
        if (error instanceof DOMException && error.name === 'AbortError') {
            return;
        }

        if (error instanceof HttpError && (error.status === 401 || error.status === 403)) {
            const payload = error.data as UnauthorizedPayload | null;
            unauthorized.value = {
                loginUrl: payload?.login ?? '/cp/auth/login',
                message: payload?.labels?.session_expired ?? 'You are no longer logged in.',
                loginLabel: payload?.labels?.login ?? 'Log in',
                dismissLabel: payload?.labels?.dismiss ?? 'Dismiss',
            };
            syncTheme();
            if (!collapsed.value) {
                applyHostGeometry(false);
            }
            props.hostElement.setAttribute('data-admin-bar-state', 'unauthorized');
            return;
        }

        document.documentElement.style.removeProperty('--admin-bar-height');
        props.onDestroy();
    }
}

onMounted(() => {
    flushDeferredToasts();
    window.addEventListener('keydown', handleKeydown);

    if (typeof window.matchMedia === 'function') {
        mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQuery.addEventListener('change', syncTheme);
    }

    if (collapsed.value) {
        applyHostGeometry(true);
        props.hostElement.setAttribute('data-admin-bar-state', 'collapsed');
        return;
    }

    void loadBarData();
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
    abortController?.abort();
    mediaQuery?.removeEventListener('change', syncTheme);
});
</script>
