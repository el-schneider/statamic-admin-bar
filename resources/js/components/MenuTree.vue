<template>
    <template v-for="item in items" :key="item.id">
        <DropdownMenuSeparator v-if="item.type === 'divider'" class="my-1 h-px bg-ab-border" />

        <DropdownMenuSub v-else-if="item.type === 'group' && item.items.length > 0">
            <DropdownMenuSubTrigger
                :ref="(el) => setSubTriggerRef(item.id, el)"
                :class="[
                    'ab-menu-item data-[state=open]:bg-ab-surface-hover',
                    item.variant === 'destructive'
                        ? 'text-ab-danger-fg focus:bg-ab-danger-bg data-[highlighted]:bg-ab-danger-bg'
                        : 'text-ab-fg',
                ]"
            >
                <BarIcon v-if="item.icon" :name="item.icon" />
                <span class="truncate">{{ item.label }}</span>
                <BarIcon name="chevron-right" size="xs" class="ms-auto text-ab-muted rtl:rotate-180" />
            </DropdownMenuSubTrigger>

            <DropdownMenuPortal>
                <DropdownMenuSubContent
                    :ref="(el) => setSubContentRef(item.id, el)"
                    :side-offset="6"
                    class="ab-panel"
                    @pointer-down-outside="onSubOutside(item.id, $event)"
                    @focus-outside="onSubOutside(item.id, $event)"
                >
                    <MenuTree :items="item.items" :busy-id="busyId" @action="$emit('action', $event)" />
                </DropdownMenuSubContent>
            </DropdownMenuPortal>
        </DropdownMenuSub>

        <DropdownMenuItem
            v-else-if="item.type === 'group' && item.url"
            as-child
            :class="[
                'ab-menu-item',
                item.variant === 'destructive'
                    ? 'text-ab-danger-fg focus:bg-ab-danger-bg data-[highlighted]:bg-ab-danger-bg'
                    : 'text-ab-fg',
            ]"
        >
            <a
                :href="item.url"
                :target="item.new_tab ? '_blank' : undefined"
                :rel="item.new_tab ? 'noopener noreferrer' : undefined"
            >
                <BarIcon v-if="item.icon" :name="item.icon" />
                <span class="truncate">{{ item.label }}</span>
            </a>
        </DropdownMenuItem>

        <DropdownMenuItem
            v-else-if="item.type === 'link'"
            as-child
            :class="[
                'ab-menu-item',
                item.variant === 'destructive'
                    ? 'text-ab-danger-fg focus:bg-ab-danger-bg data-[highlighted]:bg-ab-danger-bg'
                    : 'text-ab-fg',
            ]"
        >
            <a
                :href="item.url"
                :target="item.new_tab ? '_blank' : undefined"
                :rel="item.new_tab ? 'noopener noreferrer' : undefined"
            >
                <BarIcon v-if="item.icon" :name="item.icon" />
                <span class="truncate">{{ item.label }}</span>
                <StatusPill v-if="item.badge" :label="item.badge" :variant="item.badge_variant" class="ms-auto" />
            </a>
        </DropdownMenuItem>

        <DropdownMenuItem
            v-else-if="item.type === 'action'"
            :disabled="busyId === item.id"
            :class="[
                'ab-menu-item',
                item.variant === 'destructive'
                    ? 'text-ab-danger-fg focus:bg-ab-danger-bg data-[highlighted]:bg-ab-danger-bg'
                    : 'text-ab-fg',
            ]"
            @select="$emit('action', item)"
        >
            <BarIcon
                v-if="busyId === item.id || item.icon"
                :name="busyId === item.id ? 'loader' : item.icon"
                :class="busyId === item.id ? 'animate-spin' : ''"
            />
            <span class="truncate">{{ item.label }}</span>
        </DropdownMenuItem>

        <DropdownMenuItem v-else-if="item.type === 'badge' && item.url" as-child class="ab-menu-item text-ab-fg">
            <a
                :href="item.url"
                :target="item.new_tab ? '_blank' : undefined"
                :rel="item.new_tab ? 'noopener noreferrer' : undefined"
            >
                <StatusPill :label="item.label" :variant="item.variant" :icon="item.icon" :title="item.title" />
            </a>
        </DropdownMenuItem>

        <div
            v-else-if="item.type === 'badge'"
            class="flex items-center justify-between gap-2 px-2 py-1.5 text-sm text-ab-muted"
        >
            <StatusPill :label="item.label" :variant="item.variant" :icon="item.icon" :title="item.title" />
        </div>
    </template>
</template>

<script setup lang="ts">
import { preventShadowOutsideDismiss } from '@/lib/outside';
import type { ActionBarItem, MenuItem } from '@/types';
import {
    DropdownMenuItem,
    DropdownMenuPortal,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from 'reka-ui';
import type { ComponentPublicInstance } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

defineProps<{
    items: MenuItem[];
    busyId: string | null;
}>();

defineEmits<{
    action: [item: ActionBarItem];
}>();

type RefTarget = Element | ComponentPublicInstance | null;
const subTriggers = new Map<string, HTMLElement | ComponentPublicInstance>();
const subContents = new Map<string, HTMLElement | ComponentPublicInstance>();

function setSubTriggerRef(id: string, el: RefTarget): void {
    if (el && (el instanceof HTMLElement || '$el' in el)) {
        subTriggers.set(id, el);
    } else {
        subTriggers.delete(id);
    }
}

function setSubContentRef(id: string, el: RefTarget): void {
    if (el && (el instanceof HTMLElement || '$el' in el)) {
        subContents.set(id, el);
    } else {
        subContents.delete(id);
    }
}

function onSubOutside(id: string, event: { detail: { originalEvent: Event }; preventDefault: () => void }): void {
    preventShadowOutsideDismiss(
        () => subTriggers.get(id),
        () => subContents.get(id),
    )(event);
}
</script>
