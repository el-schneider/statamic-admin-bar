<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger
            :title="user.name"
            :aria-label="user.name"
            class="inline-flex h-[28px] cursor-pointer items-center gap-1.5 rounded-sm px-1.5 text-sm font-medium text-ab-fg transition-colors outline-none hover:bg-ab-surface-hover data-[state=open]:bg-ab-surface-hover"
        >
            <AvatarRoot
                class="inline-flex h-[22px] w-[22px] items-center justify-center overflow-hidden rounded-full border border-ab-border bg-ab-surface-hover text-[11px] font-semibold"
            >
                <AvatarImage
                    v-if="user.avatar"
                    :src="user.avatar"
                    :alt="user.name"
                    class="h-full w-full object-cover"
                />
                <AvatarFallback>{{ user.initials }}</AvatarFallback>
            </AvatarRoot>
            <span class="hidden max-w-[120px] truncate lg:inline">{{ user.name }}</span>
        </DropdownMenuTrigger>

        <DropdownMenuPortal :to="portalTarget">
            <DropdownMenuContent
                align="end"
                :side-offset="6"
                class="z-[100000] min-w-[230px] rounded-md border border-ab-border bg-ab-surface p-1 text-ab-fg shadow-lg outline-none"
            >
                <div class="flex flex-col gap-2 px-2 py-2">
                    <div class="flex items-center gap-2">
                        <AvatarRoot
                            class="inline-flex h-[32px] w-[32px] shrink-0 items-center justify-center overflow-hidden rounded-full bg-ab-surface-hover text-xs font-semibold"
                        >
                            <AvatarImage
                                v-if="user.avatar"
                                :src="user.avatar"
                                :alt="user.name"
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

                    <div v-if="user.groups.length > 0" class="flex items-start gap-2 pt-1 text-xs">
                        <span class="w-[48px] shrink-0 text-ab-muted">{{ labels.groups }}</span>
                        <div class="flex flex-wrap gap-1">
                            <StatusPill v-for="group in user.groups" :key="group" :label="group" variant="outline" />
                        </div>
                    </div>

                    <div v-if="user.roles.length > 0" class="flex items-start gap-2 text-xs">
                        <span class="w-[48px] shrink-0 text-ab-muted">{{ labels.roles }}</span>
                        <div class="flex flex-wrap gap-1">
                            <StatusPill v-for="role in user.roles" :key="role" :label="role" variant="outline" />
                        </div>
                    </div>
                </div>

                <DropdownMenuSeparator class="my-1 h-px bg-ab-border" />

                <DropdownMenuItem
                    v-for="item in user.items"
                    :key="item.id"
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
                        <span>{{ item.label }}</span>
                    </a>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>

<script setup lang="ts">
import { PORTAL_TARGET_KEY } from '@/lib/portal';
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
import { inject } from 'vue';
import BarIcon from './BarIcon.vue';
import StatusPill from './StatusPill.vue';

defineProps<{
    user: UserPayload;
    labels: BarLabels;
}>();

const portalTarget = inject(PORTAL_TARGET_KEY);
</script>
