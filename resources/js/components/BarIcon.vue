<template>
    <component :is="iconComponent" v-if="iconComponent" :class="sizeClass" aria-hidden="true" />
    <span
        v-else-if="safeSvg"
        :class="['inline-flex shrink-0 items-center justify-center', sizeClass]"
        aria-hidden="true"
        v-html="safeSvg"
    />
</template>

<script setup lang="ts">
import {
    ArrowLeftRight,
    ChartColumn,
    Check,
    ChevronDown,
    ChevronRight,
    CircleAlert,
    CirclePlus,
    Code,
    Database,
    ExternalLink,
    FileText,
    Folder,
    Folders,
    Globe,
    House,
    Image,
    Layers,
    Link,
    LoaderCircle,
    LogOut,
    Pencil,
    RefreshCw,
    Settings,
    Shield,
    Sparkles,
    Tag,
    Tags,
    Trash2,
    User,
    Wrench,
    X,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        name?: string | null;
        size?: 'xs' | 'sm' | 'md';
    }>(),
    {
        name: null,
        size: 'sm',
    },
);

const ICONS: Record<string, Component> = {
    'alert-circle': CircleAlert,
    'arrow-left-right': ArrowLeftRight,
    'bar-chart': ChartColumn,
    chart: ChartColumn,
    check: Check,
    'chevron-down': ChevronDown,
    'chevron-right': ChevronRight,
    code: Code,
    database: Database,
    'external-link': ExternalLink,
    'file-text': FileText,
    folder: Folder,
    folders: Folders,
    globe: Globe,
    home: House,
    image: Image,
    layers: Layers,
    link: Link,
    loader: LoaderCircle,
    'log-out': LogOut,
    pencil: Pencil,
    'plus-circle': CirclePlus,
    'refresh-cw': RefreshCw,
    settings: Settings,
    shield: Shield,
    sparkles: Sparkles,
    tag: Tag,
    tags: Tags,
    'trash-2': Trash2,
    user: User,
    wrench: Wrench,
    x: X,
    zap: Zap,
};

const sizeClass = computed(() => {
    if (props.size === 'xs') {
        return 'h-3 w-3 shrink-0';
    }
    if (props.size === 'md') {
        return 'h-4 w-4 shrink-0';
    }

    return 'h-[14px] w-[14px] shrink-0';
});

const iconComponent = computed<Component | null>(() => {
    if (!props.name) {
        return null;
    }

    return ICONS[props.name] ?? null;
});

/**
 * Allows custom addons to pass inline SVG icons while stripping scripts and event handlers.
 */
const safeSvg = computed<string | null>(() => {
    if (!props.name || iconComponent.value) {
        return null;
    }

    const trimmed = props.name.trim();
    if (!trimmed.startsWith('<svg')) {
        return null;
    }

    try {
        const doc = new DOMParser().parseFromString(trimmed, 'image/svg+xml');
        const svg = doc.querySelector('svg');
        if (!svg || doc.querySelector('parsererror')) {
            return null;
        }

        for (const el of svg.querySelectorAll('script, foreignObject')) {
            el.remove();
        }

        for (const el of [svg, ...svg.querySelectorAll('*')]) {
            for (const attr of Array.from(el.attributes)) {
                const lower = attr.name.toLowerCase();
                if (lower.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) {
                    el.removeAttribute(attr.name);
                }
            }
        }

        svg.setAttribute('width', '100%');
        svg.setAttribute('height', '100%');

        return svg.outerHTML;
    } catch {
        return null;
    }
});
</script>
