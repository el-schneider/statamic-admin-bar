<template>
    <DropdownMenuRoot v-if="item.type === 'group' && item.items.length > 0" :modal="false">
        <DropdownMenuTrigger
            ref="triggerRef"
            :title="item.label"
            :class="[
                'ab-trigger',
                item.variant === 'destructive' ? 'text-ab-danger-fg hover:bg-ab-danger-bg' : 'text-ab-fg',
            ]"
        >
            <BarIcon v-if="item.icon" :name="item.icon" />
            <span :class="item.icon ? 'sr-only sm:not-sr-only' : ''">{{ item.label }}</span>
            <BarIcon name="chevron-down" size="xs" class="text-ab-muted" />
        </DropdownMenuTrigger>

        <DropdownMenuPortal>
            <DropdownMenuContent
                ref="contentRef"
                :align="align"
                :side-offset="6"
                class="ab-panel"
                @pointer-down-outside="onOutside"
                @focus-outside="onOutside"
            >
                <MenuTree :items="item.items" :busy-id="busyId" @action="$emit('action', $event)" />
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>

    <a
        v-else-if="item.type === 'group' && item.url"
        :href="item.url"
        :target="item.new_tab ? '_blank' : undefined"
        :rel="item.new_tab ? 'noopener noreferrer' : undefined"
        :title="item.label"
        :class="[
            'ab-trigger',
            item.variant === 'destructive' ? 'text-ab-danger-fg hover:bg-ab-danger-bg' : 'text-ab-fg',
        ]"
    >
        <BarIcon v-if="item.icon" :name="item.icon" />
        <span :class="item.icon ? 'sr-only sm:not-sr-only' : ''">{{ item.label }}</span>
    </a>

    <a
        v-else-if="item.type === 'link'"
        :href="item.url"
        :target="item.new_tab ? '_blank' : undefined"
        :rel="item.new_tab ? 'noopener noreferrer' : undefined"
        :title="item.label"
        :aria-label="item.id === 'home' ? item.label : undefined"
        :class="[
            'ab-trigger',
            item.variant === 'destructive' ? 'text-ab-danger-fg hover:bg-ab-danger-bg' : 'text-ab-fg',
        ]"
    >
        <BarIcon v-if="item.icon" :name="item.icon" />
        <span v-if="item.id !== 'home'" :class="item.icon ? 'sr-only sm:not-sr-only' : ''">{{ item.label }}</span>
        <StatusPill v-if="item.badge" :label="item.badge" :variant="item.badge_variant" />
    </a>

    <button
        v-else-if="item.type === 'action'"
        type="button"
        :disabled="busyId === item.id"
        :title="item.label"
        :class="[
            'ab-trigger-bordered',
            item.variant === 'destructive' ? 'text-ab-danger-fg hover:bg-ab-danger-bg' : 'text-ab-fg',
        ]"
        @click="$emit('action', item)"
    >
        <BarIcon
            v-if="busyId === item.id || item.icon"
            :name="busyId === item.id ? 'loader' : item.icon"
            :class="busyId === item.id ? 'animate-spin' : ''"
        />
        <span :class="item.icon ? 'sr-only sm:not-sr-only' : ''">{{ item.label }}</span>
    </button>

    <a
        v-else-if="item.type === 'badge' && item.url"
        :href="item.url"
        :target="item.new_tab ? '_blank' : undefined"
        :rel="item.new_tab ? 'noopener noreferrer' : undefined"
        :title="item.title || undefined"
        class="ab-focus inline-flex items-center rounded-sm no-underline"
    >
        <StatusPill :label="item.label" :variant="item.variant" :icon="item.icon" />
    </a>

    <StatusPill
        v-else-if="item.type === 'badge'"
        :label="item.label"
        :variant="item.variant"
        :icon="item.icon"
        :title="item.title"
    />
</template>

<script setup lang="ts">
import { preventShadowOutsideDismiss } from '@/lib/outside';
import type { ActionBarItem, MenuItem } from '@/types';
import { DropdownMenuContent, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { ref } from 'vue';
import BarIcon from './BarIcon.vue';
import MenuTree from './MenuTree.vue';
import StatusPill from './StatusPill.vue';

withDefaults(
    defineProps<{
        item: MenuItem;
        busyId: string | null;
        align?: 'start' | 'end';
    }>(),
    {
        align: 'start',
    },
);

defineEmits<{
    action: [item: ActionBarItem];
}>();

const triggerRef = ref();
const contentRef = ref();
const onOutside = preventShadowOutsideDismiss(triggerRef, contentRef);
</script>
