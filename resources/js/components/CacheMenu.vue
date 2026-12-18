<template>
    <div class="flex items-center gap-1">
        <!-- Quick 1-click per-route static cache clear -->
        <button
            v-if="cache.static_enabled && cache.clear_page_url"
            type="button"
            :disabled="busy !== null"
            :title="cache.clear_page_label"
            :aria-label="cache.clear_page_label"
            class="inline-flex h-[28px] w-[28px] cursor-pointer items-center justify-center rounded-sm border border-ab-border text-ab-fg transition-colors hover:bg-ab-surface-hover disabled:cursor-wait disabled:opacity-50"
            @click="clearCurrentPage"
        >
            <BarIcon
                :name="busy === 'static-page' ? 'loader' : 'refresh-cw'"
                :class="busy === 'static-page' ? 'animate-spin' : ''"
            />
        </button>

        <!-- Full Cache Dropdown -->
        <DropdownMenuRoot @update:open="handleOpen">
            <DropdownMenuTrigger
                :title="cache.label"
                :aria-label="cache.label"
                class="inline-flex h-[28px] cursor-pointer items-center gap-1.5 rounded-sm border border-ab-border px-2 text-sm font-medium text-ab-fg transition-colors outline-none hover:bg-ab-surface-hover data-[state=open]:bg-ab-surface-hover"
            >
                <BarIcon name="trash-2" />
                <span class="hidden lg:inline">{{ cache.label }}</span>
            </DropdownMenuTrigger>

            <DropdownMenuPortal :to="portalTarget">
                <DropdownMenuContent
                    align="end"
                    :side-offset="6"
                    class="z-[100000] min-w-[270px] rounded-md border border-ab-border bg-ab-surface p-1 text-ab-fg shadow-lg outline-none"
                >
                    <div
                        v-for="item in cache.items"
                        :key="item.id"
                        class="flex items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-ab-surface-hover"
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

                        <div class="flex shrink-0 items-center gap-1">
                            <button
                                v-if="item.supports_current_page"
                                type="button"
                                :disabled="busy !== null"
                                :title="labels.clear_current_page"
                                :aria-label="labels.clear_current_page"
                                class="inline-flex h-[24px] cursor-pointer items-center gap-1 rounded-sm border border-ab-border px-1.5 text-xs font-medium text-ab-fg transition-colors hover:bg-ab-bg disabled:opacity-50"
                                @click="clearCurrentPage"
                            >
                                <BarIcon name="refresh-cw" size="xs" />
                                <span>{{ labels.clear_current_page }}</span>
                            </button>
                            <button
                                type="button"
                                :disabled="busy !== null"
                                :title="`${labels.clear_all_type}: ${item.label}`"
                                :aria-label="`${labels.clear_all_type}: ${item.label}`"
                                class="inline-flex h-[24px] w-[24px] cursor-pointer items-center justify-center rounded-sm border border-ab-border text-ab-danger-fg transition-colors hover:bg-ab-danger-bg disabled:opacity-50"
                                @click="clearCache(item)"
                            >
                                <BarIcon
                                    :name="busy === item.id ? 'loader' : 'trash-2'"
                                    size="xs"
                                    :class="busy === item.id ? 'animate-spin' : ''"
                                />
                            </button>
                        </div>
                    </div>
                </DropdownMenuContent>
            </DropdownMenuPortal>
        </DropdownMenuRoot>
    </div>
</template>

<script setup lang="ts">
import { requestJson } from '@/lib/http';
import { PORTAL_TARGET_KEY } from '@/lib/portal';
import { pushToast, queueDeferredToast } from '@/lib/toast';
import type { ActionResponse, BarLabels, CacheMenuItem, CachePayload, FormattedCacheStats } from '@/types';
import { DropdownMenuContent, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { inject, ref } from 'vue';
import BarIcon from './BarIcon.vue';

const props = defineProps<{
    cache: CachePayload;
    labels: BarLabels;
}>();

const portalTarget = inject(PORTAL_TARGET_KEY);
const stats = ref<FormattedCacheStats | null>(null);
const loadedStats = ref(false);
const busy = ref<string | null>(null);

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
    if (!open || loadedStats.value) {
        return;
    }

    try {
        stats.value = await requestJson<FormattedCacheStats>(props.cache.stats_url);
        loadedStats.value = true;
    } catch {
        // Ignore transient stats errors.
    }
}

async function clearCurrentPage(): Promise<void> {
    if (!props.cache.clear_page_url || busy.value !== null) {
        return;
    }

    busy.value = 'static-page';
    try {
        const currentUrl = window.location.href.split('#')[0];
        const response = await requestJson<ActionResponse>(props.cache.clear_page_url, {
            method: 'POST',
            body: { url: currentUrl },
        });

        if (response.message) {
            queueDeferredToast(response.message, 'success');
        }

        window.location.reload();
    } catch {
        pushToast('Failed to clear page cache.', 'error');
        busy.value = null;
    }
}

async function clearCache(item: CacheMenuItem): Promise<void> {
    if (busy.value !== null) {
        return;
    }

    busy.value = item.id;
    try {
        const response = await requestJson<ActionResponse>(item.url, {
            method: 'POST',
        });

        if (response.message) {
            queueDeferredToast(response.message, 'success');
        }

        window.location.reload();
    } catch {
        pushToast('Failed to clear cache.', 'error');
        busy.value = null;
    }
}
</script>
