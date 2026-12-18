<template>
    <div class="flex items-center gap-1.5">
        <!-- 1. Primary Action: Edit current entry or term (20px solid optically balances adjacent 22px bordered controls) -->
        <a
            v-if="entry.show_edit && current?.edit_url"
            :href="current.edit_url"
            :target="entry.new_tab ? '_blank' : undefined"
            :rel="entry.new_tab ? 'noopener noreferrer' : undefined"
            :title="labels.edit"
            class="inline-flex h-[20px] cursor-pointer items-center gap-1 rounded-sm bg-ab-accent px-1.5 text-xs leading-none font-medium text-ab-accent-fg no-underline transition-opacity outline-none select-none hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
        >
            <BarIcon name="pencil" size="2xs" />
            <span class="sr-only sm:not-sr-only">{{ labels.edit }}</span>
        </a>

        <!-- 2. Entry Publish Status Toggle Pill (paired directly with Edit) -->
        <button
            v-if="entry.show_publish_toggle && current?.update_url"
            type="button"
            role="switch"
            :aria-checked="localPublished"
            :aria-label="labels.published"
            :disabled="toggling"
            :title="`${publishStatusLabel} — ${localPublished ? labels.click_to_unpublish : labels.click_to_publish}`"
            :class="[
                'inline-flex h-[22px] cursor-pointer items-center gap-[5px] rounded-sm border px-[7px] text-[12px] leading-none font-medium whitespace-nowrap transition-colors outline-none select-none focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent disabled:cursor-wait disabled:opacity-60',
                publishPillClass,
            ]"
            @click="handleToggle(!localPublished)"
        >
            <BarIcon v-if="toggling" name="loader" size="2xs" class="animate-spin" />
            <span v-else :class="['h-[6px] w-[6px] shrink-0 rounded-full', publishDotClass]" aria-hidden="true" />
            <span class="sr-only md:not-sr-only">{{ publishStatusLabel }}</span>
        </button>
        <StatusPill
            v-else-if="current?.status"
            class="hidden md:inline-flex"
            :status="current.status"
            :label="current.localized_status"
        />

        <!-- 3. Multi-site Localizations Switcher -->
        <PopoverRoot v-if="entry.show_site_switcher">
            <PopoverTrigger
                ref="switcherTriggerRef"
                :title="`${labels.localizations} — ${labels.localizations_hint}`"
                :aria-label="`${labels.switch_site} (${entry.short_site_label ?? entry.short_locale})`"
                class="ab-trigger-bordered"
            >
                <BarIcon name="globe" />
                <span class="text-xs leading-none font-semibold uppercase tracking-wide">
                    {{ entry.short_site_label ?? entry.short_locale }}
                </span>
                <BarIcon name="chevron-down" size="xs" class="text-ab-muted" />
            </PopoverTrigger>

            <PopoverPortal>
                <PopoverContent
                    ref="switcherContentRef"
                    align="end"
                    :side-offset="6"
                    class="ab-panel min-w-[300px]"
                    @pointer-down-outside="onSwitcherOutside"
                    @focus-outside="onSwitcherOutside"
                >
                    <div class="px-2 py-1">
                        <div class="text-xs font-semibold uppercase tracking-wider text-ab-muted">
                            {{ labels.localizations }}
                        </div>
                        <div class="text-xs text-ab-muted">{{ labels.localizations_hint }}</div>
                    </div>

                    <div class="my-1 h-px bg-ab-border" />

                    <div class="grid grid-cols-[minmax(0,1fr)_auto_auto_52px] items-center gap-x-2.5 gap-y-0.5">
                        <template v-for="loc in entry.localizations" :key="loc.site_handle">
                            <div
                                :class="[
                                    'col-span-4 grid grid-cols-subgrid items-center rounded-sm px-2 py-1.5 text-sm transition-colors',
                                    loc.is_current ? 'bg-ab-surface-hover font-medium' : 'hover:bg-ab-surface-hover',
                                ]"
                            >
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <span
                                        :class="[
                                            'h-1.5 w-1.5 shrink-0 rounded-full',
                                            loc.is_current ? 'bg-ab-accent' : 'bg-transparent',
                                        ]"
                                        aria-hidden="true"
                                    />
                                    <span class="truncate">{{ loc.site_name }}</span>
                                </div>

                                <span
                                    class="rounded-sm border border-ab-border px-1.5 py-0.5 text-center text-[10px] font-medium uppercase leading-none text-ab-muted"
                                >
                                    {{ loc.short_locale }}
                                </span>

                                <div class="flex justify-start">
                                    <StatusPill v-if="loc.status" :status="loc.status" :label="loc.localized_status" />
                                </div>

                                <div class="flex items-center justify-end gap-1">
                                    <a
                                        v-if="loc.url && !loc.is_current"
                                        :href="loc.url"
                                        :title="`${labels.switch_site}: ${loc.site_name}`"
                                        :aria-label="`${labels.switch_site}: ${loc.site_name}`"
                                        class="inline-flex h-[24px] w-[24px] items-center justify-center rounded-sm border border-ab-border text-ab-fg no-underline transition-colors hover:bg-ab-bg focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
                                    >
                                        <BarIcon name="arrow-left-right" size="xs" />
                                    </a>
                                    <a
                                        v-if="loc.edit_url"
                                        :href="loc.edit_url"
                                        :target="entry.new_tab ? '_blank' : undefined"
                                        :rel="entry.new_tab ? 'noopener noreferrer' : undefined"
                                        :title="`${loc.status === 'missing' ? labels.create_localization : labels.edit}: ${loc.site_name}`"
                                        :aria-label="`${loc.status === 'missing' ? labels.create_localization : labels.edit}: ${loc.site_name}`"
                                        class="inline-flex h-[24px] w-[24px] items-center justify-center rounded-sm border border-ab-border text-ab-fg no-underline transition-colors hover:bg-ab-bg focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
                                    >
                                        <BarIcon
                                            :name="loc.status === 'missing' ? 'plus-circle' : 'pencil'"
                                            size="xs"
                                        />
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </PopoverContent>
            </PopoverPortal>
        </PopoverRoot>
    </div>
</template>

<script setup lang="ts">
import { extractErrorMessage, requestJson } from '@/lib/http';
import { preventShadowOutsideDismiss } from '@/lib/outside';
import { pushToast, queueDeferredToast } from '@/lib/toast';
import type { ActionResponse, BarLabels, EntryPayload } from '@/types';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

const props = defineProps<{
    entry: EntryPayload;
    labels: BarLabels;
}>();

const switcherTriggerRef = ref();
const switcherContentRef = ref();
const onSwitcherOutside = preventShadowOutsideDismiss(switcherTriggerRef, switcherContentRef);
const toggling = ref(false);

const current = computed(() => props.entry.localizations.find((loc) => loc.is_current));
const localPublished = ref(Boolean(current.value?.published));
const publishStatusLabel = computed(() => {
    if (localPublished.value === Boolean(current.value?.published) && current.value?.localized_status) {
        return current.value.localized_status;
    }

    return localPublished.value ? props.labels.published : props.labels.draft;
});

const publishStatusVariant = computed<'success' | 'warning' | 'danger'>(() => {
    if (localPublished.value === Boolean(current.value?.published)) {
        if (current.value?.status === 'expired') {
            return 'danger';
        }
        if (current.value?.status === 'scheduled' || current.value?.status === 'draft') {
            return 'warning';
        }
    }

    return localPublished.value ? 'success' : 'warning';
});

const publishPillClass = computed(() => {
    if (publishStatusVariant.value === 'danger') {
        return 'border-ab-danger-dot/30 bg-ab-danger-bg text-ab-danger-fg hover:bg-ab-danger-bg-hover';
    }
    if (publishStatusVariant.value === 'warning') {
        return 'border-ab-warning-dot/30 bg-ab-warning-bg text-ab-warning-fg hover:bg-ab-warning-bg-hover';
    }

    return 'border-ab-success-dot/25 bg-ab-success-bg text-ab-success-fg hover:bg-ab-success-bg-hover';
});

const publishDotClass = computed(() => {
    if (!localPublished.value) {
        return 'border-[1.5px] border-ab-warning-dot bg-transparent';
    }
    if (publishStatusVariant.value === 'danger') {
        return 'bg-ab-danger-dot';
    }
    if (publishStatusVariant.value === 'warning') {
        return 'bg-ab-warning-dot';
    }

    return 'bg-ab-success-dot';
});

watch(
    () => current.value?.published,
    (value) => {
        localPublished.value = Boolean(value);
    },
);

async function handleToggle(nextPublished: boolean): Promise<void> {
    if (!current.value?.update_url || toggling.value) {
        return;
    }

    const previous = localPublished.value;
    localPublished.value = nextPublished;
    toggling.value = true;

    try {
        const { data } = await requestJson<ActionResponse>(current.value.update_url, {
            method: 'PUT',
            body: { published: nextPublished },
        });

        if (data?.message) {
            queueDeferredToast(data.message, 'success');
        }

        window.location.reload();
    } catch (error: unknown) {
        localPublished.value = previous;
        pushToast(extractErrorMessage(error, props.labels.entry_update_failed), 'error');
        toggling.value = false;
    }
}
</script>
