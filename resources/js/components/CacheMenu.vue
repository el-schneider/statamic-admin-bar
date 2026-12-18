<template>
    <PopoverRoot @update:open="handleOpen">
        <!-- Joined split button when static caching is active: left clears this page, right opens all caches -->
        <div
            v-if="cache.static_enabled && cache.clear_page_url"
            class="inline-flex h-[24px] items-stretch overflow-hidden rounded-sm border border-ab-border"
        >
            <button
                type="button"
                :disabled="busy !== null"
                :title="`${labels.clear_current_page} (${currentPath})`"
                :aria-label="labels.clear_current_page"
                class="inline-flex cursor-pointer items-center gap-1 px-1.5 text-[12px] leading-none font-medium text-ab-fg transition-colors outline-none hover:bg-ab-surface-hover focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ab-accent disabled:cursor-wait disabled:opacity-50"
                @click="clearCurrentPage"
            >
                <BarIcon
                    :name="busy === 'static-page' ? 'loader' : 'rotate-ccw'"
                    :class="busy === 'static-page' ? 'animate-spin' : ''"
                />
                <span class="sr-only lg:not-sr-only">{{ labels.clear_page_short }}</span>
            </button>

            <PopoverTrigger
                ref="cacheTriggerRef"
                :title="cache.label"
                :aria-label="cache.label"
                class="inline-flex w-[20px] cursor-pointer items-center justify-center border-s border-ab-border text-ab-muted transition-colors outline-none hover:bg-ab-surface-hover hover:text-ab-fg focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ab-accent data-[state=open]:bg-ab-surface-hover data-[state=open]:text-ab-fg"
            >
                <BarIcon name="chevron-down" size="xs" />
            </PopoverTrigger>
        </div>

        <!-- Single cache menu button when static caching is disabled -->
        <PopoverTrigger
            v-else
            ref="cacheTriggerRef"
            :title="cache.label"
            :aria-label="cache.label"
            class="ab-trigger-bordered"
        >
            <BarIcon name="trash-2" />
            <span class="sr-only lg:not-sr-only">{{ cache.label }}</span>
            <BarIcon name="chevron-down" size="xs" class="text-ab-muted" />
        </PopoverTrigger>

        <PopoverPortal>
            <PopoverContent
                align="end"
                :side-offset="6"
                class="ab-panel min-w-[270px]"
                @pointer-down-outside="onCacheOutside"
            >
                <!-- Prominent per-route static cache action -->
                <template v-if="cache.static_enabled && cache.clear_page_url">
                    <button
                        type="button"
                        :disabled="busy !== null"
                        class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-sm px-2 py-2 text-start text-sm font-medium text-ab-fg transition-colors hover:bg-ab-surface-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent disabled:cursor-wait disabled:opacity-50"
                        @click="clearCurrentPage"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <BarIcon
                                :name="busy === 'static-page' ? 'loader' : 'rotate-ccw'"
                                :class="busy === 'static-page' ? 'animate-spin' : ''"
                            />
                            <span class="truncate">{{ labels.clear_current_page }}</span>
                        </span>
                        <span
                            class="max-w-[110px] truncate rounded-sm border border-ab-border px-1.5 py-0.5 font-mono text-[11px] text-ab-muted"
                        >
                            {{ currentPath }}
                        </span>
                    </button>

                    <div class="my-1 h-px bg-ab-border" />
                </template>

                <!-- Global cache rows -->
                <div
                    v-for="item in cache.items"
                    :key="item.id"
                    class="flex items-center justify-between gap-3 rounded-sm px-2 py-1.5 text-sm hover:bg-ab-surface-hover"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <BarIcon :name="item.icon" class="text-ab-muted" />
                        <div class="min-w-0">
                            <div class="truncate font-medium">{{ item.label }}</div>
                            <div v-if="statFor(item.type)" class="truncate text-xs text-ab-muted">
                                {{ statFor(item.type) }}
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="busy !== null"
                        :title="`${labels.clear_all_type}: ${item.label}`"
                        :aria-label="`${labels.clear_all_type}: ${item.label}`"
                        class="inline-flex h-[24px] w-[24px] shrink-0 cursor-pointer items-center justify-center rounded-sm border border-ab-border text-ab-danger-fg transition-colors hover:bg-ab-danger-bg focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent disabled:opacity-50"
                        @click="runClear(item.id, item.url)"
                    >
                        <BarIcon
                            :name="busy === item.id ? 'loader' : 'trash-2'"
                            size="xs"
                            :class="busy === item.id ? 'animate-spin' : ''"
                        />
                    </button>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>

<script setup lang="ts">
import { currentPageUrl, extractErrorMessage, requestJson } from '@/lib/http';
import { preventTriggerOutsideDismiss } from '@/lib/outside';
import { pushToast, queueDeferredToast } from '@/lib/toast';
import type { ActionResponse, BarLabels, CacheMenuItem, CachePayload, FormattedCacheStats } from '@/types';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, ref } from 'vue';
import BarIcon from './BarIcon.vue';

const props = defineProps<{
    cache: CachePayload;
    labels: BarLabels;
}>();

const cacheTriggerRef = ref();
const onCacheOutside = preventTriggerOutsideDismiss(cacheTriggerRef);

const stats = ref<FormattedCacheStats | null>(null);
const busy = ref<string | null>(null);
let statsLoaded = false;
let statsLoading = false;

const currentPath = computed(() => window.location.pathname || '/');

function statFor(type: CacheMenuItem['type']): string | null {
    if (!stats.value) {
        return null;
    }

    switch (type) {
        case 'stache':
            return stats.value.stache;
        case 'static':
            return stats.value.static;
        case 'image':
            return stats.value.images;
        case 'application':
            return stats.value.cache;
        default:
            return null;
    }
}

async function handleOpen(open: boolean): Promise<void> {
    if (!open || statsLoaded || statsLoading) {
        return;
    }

    statsLoading = true;
    try {
        const { data } = await requestJson<FormattedCacheStats>(props.cache.stats_url);
        stats.value = data;
        statsLoaded = true;
    } catch {
        // Ignore transient stats errors.
    } finally {
        statsLoading = false;
    }
}

function clearCurrentPage(): void {
    if (!props.cache.clear_page_url) {
        return;
    }

    void runClear('static-page', props.cache.clear_page_url, { url: currentPageUrl() });
}

async function runClear(key: string, url: string, body?: Record<string, unknown>): Promise<void> {
    if (busy.value !== null) {
        return;
    }

    busy.value = key;
    try {
        const { data } = await requestJson<ActionResponse>(url, {
            method: 'POST',
            body,
        });

        if (data?.message) {
            queueDeferredToast(data.message, 'success');
        }

        window.location.reload();
    } catch (error: unknown) {
        pushToast(extractErrorMessage(error, props.labels.cache_clear_failed), 'error');
        busy.value = null;
    }
}
</script>
