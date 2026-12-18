import type { InjectionKey, Ref } from 'vue';

export const PORTAL_TARGET_KEY: InjectionKey<Ref<HTMLElement | undefined>> = Symbol('admin-bar-portal-target');
