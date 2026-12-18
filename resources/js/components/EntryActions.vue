<template>
    <div class="flex items-center gap-1.5">
        <!-- 1. Primary Action: Edit current entry or term -->
        <a
            v-if="entry.show_edit && current?.edit_url"
            :href="current.edit_url"
            :target="entry.new_tab ? '_blank' : undefined"
            :rel="entry.new_tab ? 'noopener noreferrer' : undefined"
            :title="labels.edit"
            class="inline-flex h-[24px] cursor-pointer items-center gap-1 rounded-sm bg-ab-accent px-2 text-[12px] leading-none font-medium text-ab-accent-fg no-underline transition-opacity outline-none select-none hover:opacity-85 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent"
        >
            <BarIcon name="pencil" />
            <span class="sr-only sm:not-sr-only">{{ labels.edit }}</span>
        </a>

        <!-- 2. Entry Publish Toggle & Status (paired directly with Edit) -->
        <div v-if="entry.show_publish_toggle && current?.update_url" class="inline-flex items-center gap-1">
            <SwitchRoot
                :model-value="localPublished"
                :disabled="toggling"
                :aria-label="labels.publish"
                :title="`${labels.publish}: ${current.localized_status ?? ''}`"
                class="relative inline-flex h-[16px] w-[28px] shrink-0 cursor-pointer items-center rounded-full border border-transparent bg-ab-border transition-colors outline-none focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ab-accent data-[state=checked]:bg-ab-accent disabled:cursor-wait disabled:opacity-50"
                @update:model-value="handleToggle"
            >
                <SwitchThumb
                    class="pointer-events-none block h-[12px] w-[12px] translate-x-[1px] rounded-full bg-ab-bg shadow-xs transition-transform data-[state=checked]:translate-x-[13px] rtl:-translate-x-[1px] rtl:data-[state=checked]:-translate-x-[13px]"
                />
            </SwitchRoot>
            <StatusPill
                v-if="current.status"
                class="hidden md:inline-flex"
                :status="current.status"
                :label="current.localized_status"
            />
        </div>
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
                :aria-label="labels.switch_site"
                class="ab-trigger-bordered"
            >
                <BarIcon name="globe" />
                <span class="text-[11px] font-semibold uppercase tracking-wide">
                    {{ entry.short_site_label ?? entry.short_locale }}
                </span>
                <BarIcon name="chevron-down" size="xs" class="text-ab-muted" />
            </PopoverTrigger>

            <PopoverPortal>
                <PopoverContent
                    align="end"
                    :side-offset="6"
                    class="ab-panel min-w-[300px]"
                    @pointer-down-outside="onSwitcherOutside"
                >
                    <div class="px-2 pt-1 pb-1.5">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-ab-muted">
                            {{ labels.localizations }}
                        </div>
                        <div class="text-xs text-ab-muted">{{ labels.localizations_hint }}</div>
                    </div>

                    <div class="mb-1 h-px bg-ab-border" />

                    <div class="grid grid-cols-[minmax(0,1fr)_auto_auto_52px] items-center gap-x-2.5 gap-y-0.5">
                        <template v-for="loc in entry.localizations" :key="loc.site_handle">
                            <div
                                :class="[
                                    'col-span-4 grid grid-cols-subgrid items-center rounded-sm px-2 py-1.5 text-sm transition-colors',
                                    loc.is_current ? 'bg-ab-surface-hover font-medium' : 'hover:bg-ab-surface-hover/60',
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
                                        <BarIcon name="external-link" size="xs" />
                                    </a>
                                    <a
                                        v-if="loc.edit_url"
                                        :href="loc.edit_url"
                                        :target="entry.new_tab ? '_blank' : undefined"
                                        :rel="entry.new_tab ? 'noopener noreferrer' : undefined"
                                        :aria-current="loc.is_current ? 'page' : undefined"
                                        :title="`${labels.edit}: ${loc.site_name}`"
                                        :aria-label="`${labels.edit}: ${loc.site_name}`"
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
import { preventTriggerOutsideDismiss } from '@/lib/outside';
import { pushToast, queueDeferredToast } from '@/lib/toast';
import type { ActionResponse, BarLabels, EntryPayload } from '@/types';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger, SwitchRoot, SwitchThumb } from 'reka-ui';
import { computed, ref, watch } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

const props = defineProps<{
    entry: EntryPayload;
    labels: BarLabels;
}>();

const switcherTriggerRef = ref();
const onSwitcherOutside = preventTriggerOutsideDismiss(switcherTriggerRef);
const toggling = ref(false);

const current = computed(() => props.entry.localizations.find((loc) => loc.is_current));
const localPublished = ref(Boolean(current.value?.published));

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
