<template>
    <DropdownMenuRoot :modal="false">
        <DropdownMenuTrigger
            ref="userTriggerRef"
            :title="user.name"
            :aria-label="user.name"
            class="ab-trigger w-[22px] justify-center px-0"
        >
            <AvatarRoot
                class="inline-flex h-[18px] w-[18px] items-center justify-center overflow-hidden rounded-full border border-ab-border bg-ab-surface-hover text-[10px] font-semibold"
            >
                <AvatarImage v-if="user.avatar" :src="user.avatar" alt="" class="h-full w-full object-cover" />
                <AvatarFallback>{{ user.initials }}</AvatarFallback>
            </AvatarRoot>
        </DropdownMenuTrigger>

        <DropdownMenuPortal>
            <DropdownMenuContent
                ref="userContentRef"
                align="end"
                :side-offset="6"
                class="ab-panel min-w-[230px]"
                @pointer-down-outside="onUserOutside"
                @focus-outside="onUserOutside"
            >
                <div class="flex flex-col gap-2 px-2 py-2">
                    <div class="flex items-center gap-2">
                        <AvatarRoot
                            class="inline-flex h-[32px] w-[32px] shrink-0 items-center justify-center overflow-hidden rounded-full border border-ab-border bg-ab-surface-hover text-xs font-semibold"
                        >
                            <AvatarImage
                                v-if="user.avatar"
                                :src="user.avatar"
                                alt=""
                                class="h-full w-full object-cover"
                            />
                            <AvatarFallback>{{ user.initials }}</AvatarFallback>
                        </AvatarRoot>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">{{ user.name }}</div>
                            <div class="truncate text-xs text-ab-muted">{{ user.email }}</div>
                            <StatusPill
                                v-if="user.is_super"
                                :label="labels.super_admin"
                                variant="outline"
                                class="mt-1"
                            />
                        </div>
                    </div>

                    <div
                        v-if="user.groups.length > 0 || user.roles.length > 0"
                        class="grid grid-cols-[auto_1fr] items-start gap-x-2 gap-y-1.5 pt-1 text-xs"
                    >
                        <template v-if="user.groups.length > 0">
                            <span class="min-w-[48px] text-ab-muted">{{ labels.groups }}</span>
                            <div class="flex flex-wrap gap-1">
                                <StatusPill
                                    v-for="group in user.groups"
                                    :key="group"
                                    :label="group"
                                    variant="outline"
                                />
                            </div>
                        </template>

                        <template v-if="user.roles.length > 0">
                            <span class="min-w-[48px] text-ab-muted">{{ labels.roles }}</span>
                            <div class="flex flex-wrap gap-1">
                                <StatusPill v-for="role in user.roles" :key="role" :label="role" variant="outline" />
                            </div>
                        </template>
                    </div>
                </div>

                <DropdownMenuSeparator v-if="user.items.length > 0" class="my-1 h-px bg-ab-border" />

                <DropdownMenuItem
                    v-for="item in user.items"
                    :key="item.id"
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
                        <span>{{ item.label }}</span>
                    </a>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>

<script setup lang="ts">
import { preventShadowOutsideDismiss } from '@/lib/outside';
import type { BarLabels, UserPayload } from '@/types';
import {
    AvatarFallback,
    AvatarImage,
    AvatarRoot,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from 'reka-ui';
import { ref } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

defineProps<{
    user: UserPayload;
    labels: BarLabels;
}>();

const userTriggerRef = ref();
const userContentRef = ref();
const onUserOutside = preventShadowOutsideDismiss(userTriggerRef, userContentRef);
</script>
