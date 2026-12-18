<template>
    <MenubarMenu v-if="item.type === 'group'">
        <MenubarTrigger
            class="inline-flex h-[28px] cursor-pointer items-center gap-1.5 rounded-sm px-2 text-sm font-medium text-ab-fg transition-colors outline-none select-none hover:bg-ab-surface-hover data-[state=open]:bg-ab-surface-hover"
        >
            <BarIcon v-if="item.icon" :name="item.icon" />
            <span class="hidden sm:inline">{{ item.label }}</span>
            <BarIcon name="chevron-down" size="xs" class="text-ab-muted" />
        </MenubarTrigger>

        <MenubarPortal :to="portalTarget">
            <MenubarContent
                :side-offset="6"
                :align-offset="-2"
                class="z-[100000] min-w-[180px] rounded-md border border-ab-border bg-ab-surface p-1 text-ab-fg shadow-lg outline-none"
            >
                <MenuTree :items="item.items" @action="$emit('action', $event)" />
            </MenubarContent>
        </MenubarPortal>
    </MenubarMenu>

    <a
        v-else-if="item.type === 'link'"
        :href="item.url"
        :target="item.new_tab ? '_blank' : undefined"
        :rel="item.new_tab ? 'noopener noreferrer' : undefined"
        :title="item.label"
        :aria-label="item.label"
        :class="[
            'inline-flex h-[28px] items-center gap-1.5 rounded-sm px-2 text-sm font-medium text-ab-fg no-underline transition-colors hover:bg-ab-surface-hover',
            item.class === 'destructive' ? 'text-ab-danger-fg' : '',
        ]"
    >
        <BarIcon v-if="item.icon" :name="item.icon" />
        <span v-if="item.id !== 'home'" class="hidden sm:inline">{{ item.label }}</span>
        <StatusPill v-if="item.badge" :label="item.badge" :variant="item.badge_variant" />
    </a>

    <button
        v-else-if="item.type === 'action'"
        type="button"
        :disabled="busyId === item.id"
        :title="item.label"
        :class="[
            'inline-flex h-[28px] cursor-pointer items-center gap-1.5 rounded-sm border border-ab-border px-2 text-sm font-medium transition-colors hover:bg-ab-surface-hover disabled:cursor-wait disabled:opacity-50',
            item.variant === 'destructive' ? 'text-ab-danger-fg' : 'text-ab-fg',
        ]"
        @click="$emit('action', item)"
    >
        <BarIcon :name="busyId === item.id ? 'loader' : item.icon" :class="busyId === item.id ? 'animate-spin' : ''" />
        <span class="hidden sm:inline">{{ item.label }}</span>
    </button>

    <a
        v-else-if="item.type === 'badge' && item.url"
        :href="item.url"
        :target="item.new_tab ? '_blank' : undefined"
        :rel="item.new_tab ? 'noopener noreferrer' : undefined"
        class="inline-flex items-center no-underline"
    >
        <StatusPill :label="item.label" :variant="item.variant" :title="item.title" />
    </a>

    <StatusPill v-else-if="item.type === 'badge'" :label="item.label" :variant="item.variant" :title="item.title" />
</template>

<script setup lang="ts">
import { PORTAL_TARGET_KEY } from '@/lib/portal';
import type { ActionBarItem, MenuItem } from '@/types';
import { MenubarContent, MenubarMenu, MenubarPortal, MenubarTrigger } from 'reka-ui';
import { inject } from 'vue';
import BarIcon from './BarIcon.vue';
import MenuTree from './MenuTree.vue';
import StatusPill from './StatusPill.vue';

defineProps<{
    item: MenuItem;
    busyId: string | null;
}>();

defineEmits<{
    action: [item: ActionBarItem];
}>();

const portalTarget = inject(PORTAL_TARGET_KEY);
</script>
