<template>
    <span
        v-if="label"
        :title="title ?? label"
        :class="[
            'inline-flex items-center rounded-sm px-1.5 py-0.5 text-xs font-medium leading-none select-none',
            variantClass,
        ]"
    >
        {{ label }}
    </span>
</template>

<script setup lang="ts">
import type { BadgeVariant } from '@/types';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        label?: string | null;
        variant?: BadgeVariant;
        status?: string | null;
        title?: string | null;
    }>(),
    {
        label: null,
        variant: undefined,
        status: null,
        title: null,
    },
);

const resolvedVariant = computed<BadgeVariant>(() => {
    if (props.variant) {
        return props.variant;
    }

    switch (props.status) {
        case 'published':
            return 'success';
        case 'draft':
        case 'scheduled':
            return 'warning';
        case 'expired':
        case 'missing':
            return 'danger';
        default:
            return 'outline';
    }
});

const variantClass = computed(() => {
    switch (resolvedVariant.value) {
        case 'success':
            return 'bg-ab-success-bg text-ab-success-fg';
        case 'warning':
            return 'bg-ab-warning-bg text-ab-warning-fg';
        case 'danger':
            return 'bg-ab-danger-bg text-ab-danger-fg';
        case 'default':
            return 'bg-ab-accent text-ab-accent-fg';
        case 'outline':
        default:
            return 'border border-ab-border text-ab-muted';
    }
});
</script>
