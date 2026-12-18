<template>
    <PopoverRoot @update:open="handleOpen">
        <!-- Joined split button when static caching is active: left clears only this URL, right opens all caches -->
        <div
            v-if="cache.static_enabled && cache.clear_page_url"
            class="inline-flex h-[24px] items-stretch overflow-hidden rounded-sm border border-ab-border"
        >
            <button
                type="button"
                :disabled="busy !== null"
                :title="`${labels.clear_current_page} (${currentPath}) — ${labels.clear_current_page_hint}`"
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
                :title="`${cache.label} — ${labels.site_caches}`"
                :aria-label="cache.label"
                class="inline-flex cursor-pointer items-center gap-1 border-s border-ab-border px-1.5 text-[12px] leading-none font-medium text-ab-muted transition-colors outline-none hover:bg-ab-surface-hover hover:text-ab-fg focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ab-accent data-[state=open]:bg-ab-surface-hover data-[state=open]:text-ab-fg"
            >
                <span class="sr-only xl:not-sr-only">{{ cache.label }}</span>
                <BarIcon name="chevron-down" size="xs" />
            </PopoverTrigger>
        </div>

        <!-- Single cache menu button when static caching is disabled -->
        <PopoverTrigger
            v-else
            ref="cacheTriggerRef"
            :title="`${cache.label} — ${labels.site_caches}`"
            :aria-label="cache.label"
            class="ab-trigger-bordered"
        >
            <BarIcon name="database" />
            <span class="sr-only lg:not-sr-only">{{ cache.label }}</span>
            <BarIcon name="chevron-down" size="xs" class="text-ab-muted" />
        </PopoverTrigger>

        <PopoverPortal>
            <PopoverContent
                align="end"
                :side-offset="6"
                class="ab-panel min-w-[295px]"
                @pointer-down-outside="onCacheOutside"
            >
                <!-- Section 1: Current Page Static Cache -->
                <template v-if="cache.static_enabled && cache.clear_page_url">
                    <div class="px-2 pt-1 pb-1 text-[11px] font-semibold uppercase tracking-wider text-ab-muted">
                        {{ labels.this_page }}
                    </div>

                    <button
                        type="button"
                        :disabled="busy !== null"
                        class="flex w-full cursor-pointer items-start justify-between gap-2 rounded-sm px-2 py-1.5 text-start transition-colors hover:bg-ab-surface-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent disabled:cursor-wait disabled:opacity-50"
                        @click="clearCurrentPage"
                    >
                        <span class="flex min-w-0 items-start gap-2">
                            <BarIcon
                                :name="busy === 'static-page' ? 'loader' : 'rotate-ccw'"
                                :class="['mt-0.5 text-ab-fg', busy === 'static-page' ? 'animate-spin' : '']"
                            />
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-ab-fg">{{
                                    labels.clear_current_page
                                }}</span>
                                <span class="block text-xs text-ab-muted">{{ labels.clear_current_page_hint }}</span>
                            </span>
                        </span>
                        <span
                            class="mt-0.5 max-w-[100px] shrink-0 truncate rounded-sm border border-ab-border px-1.5 py-0.5 font-mono text-[11px] text-ab-muted"
                        >
                            {{ currentPath }}
                        </span>
                    </button>

                    <div class="my-1.5 h-px bg-ab-border" />
                </template>

                <!-- Section 2: Entire Site Caches -->
                <div class="px-2 pt-0.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-ab-muted">
                    {{ labels.site_caches }}
                </div>

                <div
                    v-for="item in individualItems"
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
                        class="inline-flex h-[24px] shrink-0 cursor-pointer items-center gap-1 rounded-sm border border-ab-border px-2 text-xs font-medium text-ab-danger-fg transition-colors hover:bg-ab-danger-bg focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent disabled:opacity-50"
                        @click="runClear(item.id, item.url)"
                    >
                        <BarIcon v-if="busy === item.id" name="loader" size="xs" class="animate-spin" />
                        <span>{{ labels.clear_all_type }}</span>
                    </button>
                </div>

                <!-- Destructive Footer: Clear All Caches -->
                <template v-if="clearAllItem">
                    <div class="my-1.5 h-px bg-ab-border" />

                    <button
                        type="button"
                        :disabled="busy !== null"
                        class="flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-sm px-2 py-1.5 text-sm font-medium text-ab-danger-fg transition-colors hover:bg-ab-danger-bg focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent disabled:cursor-wait disabled:opacity-50"
                        @click="runClear(clearAllItem.id, clearAllItem.url)"
                    >
                        <BarIcon
                            :name="busy === clearAllItem.id ? 'loader' : 'trash-2'"
                            :class="busy === clearAllItem.id ? 'animate-spin' : ''"
                        />
                        <span>{{ labels.clear_all_caches }}</span>
                    </button>
                </template>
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
const individualItems = computed(() => props.cache.items.filter((item) => item.type !== 'all'));
const clearAllItem = computed(() => props.cache.items.find((item) => item.type === 'all') ?? null);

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
