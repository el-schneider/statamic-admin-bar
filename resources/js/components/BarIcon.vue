<template>
    <component :is="iconComponent" v-if="iconComponent" :class="sizeClass" aria-hidden="true" />
    <span
        v-else-if="isInlineSvg"
        ref="svgHost"
        :class="['inline-flex shrink-0 items-center justify-center', sizeClass]"
        aria-hidden="true"
    />
</template>

<script lang="ts">
import {
    ArrowLeftRight,
    BrushCleaning,
    ChartColumn,
    ChevronDown,
    ChevronRight,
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
    LoaderCircle,
    LogOut,
    PanelTopClose,
    PanelTopOpen,
    Pencil,
    RefreshCw,
    Settings,
    Tag,
    Tags,
    Trash2,
    User,
    Wrench,
    X,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';

const ICONS: Record<string, Component> = {
    'arrow-left-right': ArrowLeftRight,
    'brush-cleaning': BrushCleaning,
    chart: ChartColumn,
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
    loader: LoaderCircle,
    'log-out': LogOut,
    'panel-top-close': PanelTopClose,
    'panel-top-open': PanelTopOpen,
    pencil: Pencil,
    'plus-circle': CirclePlus,
    'refresh-cw': RefreshCw,
    settings: Settings,
    tag: Tag,
    tags: Tags,
    'trash-2': Trash2,
    user: User,
    wrench: Wrench,
    x: X,
    zap: Zap,
};

const SVG_NS = 'http://www.w3.org/2000/svg';

const ALLOWED_TAGS = new Set([
    'svg',
    'g',
    'path',
    'circle',
    'ellipse',
    'rect',
    'line',
    'polyline',
    'polygon',
    'defs',
    'clippath',
    'lineargradient',
    'radialgradient',
    'stop',
]);

const ALLOWED_ATTRS = new Set([
    'viewbox',
    'fill',
    'stroke',
    'stroke-width',
    'stroke-linecap',
    'stroke-linejoin',
    'd',
    'cx',
    'cy',
    'r',
    'rx',
    'ry',
    'x',
    'y',
    'x1',
    'y1',
    'x2',
    'y2',
    'points',
    'width',
    'height',
    'transform',
    'opacity',
    'fill-rule',
    'clip-rule',
    'offset',
    'stop-color',
    'stop-opacity',
    'id',
]);

function cloneSafeSvgElement(source: Element): SVGElement | null {
    const tag = source.localName.toLowerCase();
    if (!ALLOWED_TAGS.has(tag)) {
        return null;
    }

    const element = document.createElementNS(SVG_NS, source.localName);

    for (const attr of Array.from(source.attributes)) {
        const lower = attr.name.toLowerCase();
        if (ALLOWED_ATTRS.has(lower)) {
            element.setAttribute(attr.name, attr.value);
        }
    }

    for (const child of Array.from(source.children)) {
        const safeChild = cloneSafeSvgElement(child);
        if (safeChild) {
            element.appendChild(safeChild);
        }
    }

    return element;
}

function buildSafeSvg(raw: string): SVGElement | null {
    try {
        const doc = new DOMParser().parseFromString(raw.trim(), 'image/svg+xml');
        if (doc.querySelector('parsererror')) {
            return null;
        }

        const root = doc.documentElement;
        if (!root || root.localName.toLowerCase() !== 'svg') {
            return null;
        }

        const cloned = cloneSafeSvgElement(root);
        if (!cloned) {
            return null;
        }

        cloned.setAttribute('width', '100%');
        cloned.setAttribute('height', '100%');

        return cloned;
    } catch {
        return null;
    }
}
</script>

<script setup lang="ts">
import { computed, ref, watchEffect } from 'vue';

const props = withDefaults(
    defineProps<{
        name?: string | null;
        size?: '2xs' | 'xs' | 'sm';
    }>(),
    {
        name: null,
        size: 'sm',
    },
);

const svgHost = ref<HTMLElement>();

const sizeClass = computed(() => {
    if (props.size === '2xs') {
        return 'h-[11px] w-[11px] shrink-0';
    }
    if (props.size === 'xs') {
        return 'h-3 w-3 shrink-0';
    }

    return 'h-[13px] w-[13px] shrink-0';
});

const iconComponent = computed<Component | null>(() => (props.name ? (ICONS[props.name] ?? null) : null));
const isInlineSvg = computed(() => Boolean(props.name && !iconComponent.value && props.name.trim().startsWith('<svg')));

watchEffect(() => {
    const host = svgHost.value;
    if (!host) {
        return;
    }

    host.replaceChildren();

    if (isInlineSvg.value && props.name) {
        const safeSvg = buildSafeSvg(props.name);
        if (safeSvg) {
            host.appendChild(safeSvg);
        }
    }
});
</script>
