<template>
    <template v-for="item in items" :key="item.id">
        <MenubarSeparator v-if="item.type === 'divider'" class="my-1 h-px bg-ab-border" />

        <MenubarSub v-else-if="item.type === 'group'">
            <MenubarSubTrigger
                class="flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm text-ab-fg outline-none select-none data-[highlighted]:bg-ab-surface-hover data-[state=open]:bg-ab-surface-hover"
            >
                <BarIcon v-if="item.icon" :name="item.icon" />
                <span class="truncate">{{ item.label }}</span>
                <BarIcon name="chevron-right" size="xs" class="ml-auto text-ab-muted" />
            </MenubarSubTrigger>

            <MenubarPortal :to="portalTarget">
                <MenubarSubContent
                    :side-offset="6"
                    class="z-[100000] min-w-[180px] rounded-md border border-ab-border bg-ab-surface p-1 text-ab-fg shadow-lg outline-none"
                >
                    <MenuTree :items="item.items" @action="$emit('action', $event)" />
                </MenubarSubContent>
            </MenubarPortal>
        </MenubarSub>

        <MenubarItem
            v-else-if="item.type === 'link'"
            as-child
            :class="[
                'flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm no-underline outline-none select-none data-[highlighted]:bg-ab-surface-hover',
                item.class === 'destructive' ? 'text-ab-danger-fg' : 'text-ab-fg',
            ]"
        >
            <a
                :href="item.url"
                :target="item.new_tab ? '_blank' : undefined"
                :rel="item.new_tab ? 'noopener noreferrer' : undefined"
            >
                <BarIcon v-if="item.icon" :name="item.icon" />
                <span class="truncate">{{ item.label }}</span>
                <StatusPill v-if="item.badge" :label="item.badge" :variant="item.badge_variant" class="ml-auto" />
            </a>
        </MenubarItem>

        <MenubarItem
            v-else-if="item.type === 'action'"
            :class="[
                'flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-none select-none data-[highlighted]:bg-ab-surface-hover',
                item.variant === 'destructive' ? 'text-ab-danger-fg' : 'text-ab-fg',
            ]"
            @select="$emit('action', item)"
        >
            <BarIcon v-if="item.icon" :name="item.icon" />
            <span class="truncate">{{ item.label }}</span>
        </MenubarItem>

        <div
            v-else-if="item.type === 'badge'"
            class="flex items-center justify-between gap-2 px-2 py-1.5 text-sm text-ab-muted"
        >
            <StatusPill :label="item.label" :variant="item.variant" :title="item.title" />
        </div>
    </template>
</template>

<script setup lang="ts">
import { PORTAL_TARGET_KEY } from '@/lib/portal';
import type { ActionBarItem, MenuItem } from '@/types';
import {
    MenubarItem,
    MenubarPortal,
    MenubarSeparator,
    MenubarSub,
    MenubarSubContent,
    MenubarSubTrigger,
} from 'reka-ui';
import { inject } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

defineProps<{
    items: MenuItem[];
}>();

defineEmits<{
    action: [item: ActionBarItem];
}>();

const portalTarget = inject(PORTAL_TARGET_KEY);
</script>
