<template>
    <div class="flex items-center gap-1.5">
        <!-- Edit current entry or term -->
        <a
            v-if="entry.show_edit && current?.edit_url"
            :href="current.edit_url"
            :target="newTab ? '_blank' : undefined"
            :rel="newTab ? 'noopener noreferrer' : undefined"
            :title="labels.edit"
            :aria-label="labels.edit"
            class="inline-flex h-[28px] items-center gap-1.5 rounded-sm border border-ab-border px-2 text-sm font-medium text-ab-fg no-underline transition-colors hover:bg-ab-surface-hover"
        >
            <BarIcon name="pencil" />
            <span class="hidden sm:inline">{{ labels.edit }}</span>
        </a>

        <!-- Multi-site Switcher -->
        <DropdownMenuRoot v-if="entry.show_site_switcher">
            <DropdownMenuTrigger
                :title="labels.switch_site"
                :aria-label="labels.switch_site"
                class="inline-flex h-[28px] cursor-pointer items-center gap-1.5 rounded-sm border border-ab-border px-2 text-sm font-medium text-ab-fg transition-colors outline-none hover:bg-ab-surface-hover data-[state=open]:bg-ab-surface-hover"
            >
                <BarIcon name="arrow-left-right" />
                <span class="text-xs font-semibold uppercase tracking-wide">
                    {{ entry.short_site_label ?? entry.short_locale }}
                </span>
            </DropdownMenuTrigger>

            <DropdownMenuPortal :to="portalTarget">
                <DropdownMenuContent
                    align="end"
                    :side-offset="6"
                    class="z-[100000] min-w-[260px] rounded-md border border-ab-border bg-ab-surface p-1 text-ab-fg shadow-lg outline-none"
                >
                    <div
                        v-for="loc in entry.localizations"
                        :key="loc.site_handle"
                        :class="[
                            'flex items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm',
                            loc.is_current ? 'bg-ab-surface-hover font-medium' : '',
                        ]"
                    >
                        <div class="flex min-w-0 items-center gap-1.5">
                            <span class="truncate">{{ loc.site_name }}</span>
                            <span
                                class="rounded-sm border border-ab-border px-1 py-0.5 text-[10px] font-medium uppercase text-ab-muted"
                            >
                                {{ loc.short_locale }}
                            </span>
                            <StatusPill :status="loc.status" :label="loc.localized_status" />
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <a
                                v-if="loc.url"
                                :href="loc.url"
                                :title="labels.switch_site"
                                :aria-label="`${labels.switch_site}: ${loc.site_name}`"
                                class="inline-flex h-[24px] w-[24px] items-center justify-center rounded-sm border border-ab-border text-ab-fg no-underline transition-colors hover:bg-ab-bg"
                            >
                                <BarIcon name="arrow-left-right" size="xs" />
                            </a>
                            <a
                                v-if="loc.edit_url"
                                :href="loc.edit_url"
                                :target="newTab ? '_blank' : undefined"
                                :rel="newTab ? 'noopener noreferrer' : undefined"
                                :title="labels.edit"
                                :aria-label="`${labels.edit}: ${loc.site_name}`"
                                class="inline-flex h-[24px] w-[24px] items-center justify-center rounded-sm border border-ab-border text-ab-fg no-underline transition-colors hover:bg-ab-bg"
                            >
                                <BarIcon :name="loc.status === 'missing' ? 'plus-circle' : 'pencil'" size="xs" />
                            </a>
                        </div>
                    </div>
                </DropdownMenuContent>
            </DropdownMenuPortal>
        </DropdownMenuRoot>

        <!-- Publish Toggle -->
        <div v-if="entry.show_publish_toggle && current?.update_url" class="inline-flex items-center gap-1.5 pl-0.5">
            <SwitchRoot
                :model-value="Boolean(current.published)"
                :disabled="toggling"
                :aria-label="current.localized_status"
                class="relative inline-flex h-[18px] w-[32px] shrink-0 cursor-pointer items-center rounded-full border border-transparent bg-ab-border transition-colors outline-none data-[state=checked]:bg-ab-accent disabled:cursor-wait disabled:opacity-50"
                @update:model-value="handleToggle"
            >
                <SwitchThumb
                    class="pointer-events-none block h-[14px] w-[14px] translate-x-[1px] rounded-full bg-ab-bg shadow-xs transition-transform data-[state=checked]:translate-x-[15px]"
                />
            </SwitchRoot>
            <StatusPill class="hidden md:inline-flex" :status="current.status" :label="current.localized_status" />
        </div>
        <StatusPill
            v-else-if="current?.status"
            class="hidden md:inline-flex"
            :status="current.status"
            :label="current.localized_status"
        />
    </div>
</template>

<script setup lang="ts">
import { requestJson } from '@/lib/http';
import { PORTAL_TARGET_KEY } from '@/lib/portal';
import { pushToast, queueDeferredToast } from '@/lib/toast';
import type { ActionResponse, BarLabels, EntryPayload } from '@/types';
import {
    DropdownMenuContent,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
    SwitchRoot,
    SwitchThumb,
} from 'reka-ui';
import { computed, inject, ref } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

const props = withDefaults(
    defineProps<{
        entry: EntryPayload;
        labels: BarLabels;
        newTab?: boolean;
    }>(),
    {
        newTab: true,
    },
);

const portalTarget = inject(PORTAL_TARGET_KEY);
const toggling = ref(false);

const current = computed(() => props.entry.localizations.find((loc) => loc.is_current));

async function handleToggle(nextPublished: boolean): Promise<void> {
    if (!current.value?.update_url || toggling.value) {
        return;
    }

    toggling.value = true;
    try {
        const response = await requestJson<ActionResponse>(current.value.update_url, {
            method: 'PUT',
            body: { published: nextPublished },
        });

        if (response.message) {
            queueDeferredToast(response.message, 'success');
        }

        window.location.reload();
    } catch {
        pushToast('Failed to update entry status.', 'error');
        toggling.value = false;
    }
}
</script>
