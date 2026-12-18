export type BadgeVariant = 'default' | 'success' | 'warning' | 'danger' | 'outline';
export type ThemePreference = 'system' | 'light' | 'dark';

export interface LinkBarItem {
    id: string;
    type: 'link';
    label: string;
    url: string;
    icon?: string;
    new_tab?: boolean;
    badge?: string;
    badge_variant?: BadgeVariant;
    class?: string;
}

export interface ActionBarItem {
    id: string;
    type: 'action';
    label: string;
    url: string;
    method: 'POST' | 'PUT' | 'DELETE';
    icon?: string;
    reload?: boolean;
    confirm?: string;
    variant?: 'default' | 'destructive';
    class?: string;
}

export interface BadgeBarItem {
    id: string;
    type: 'badge';
    label: string;
    variant: BadgeVariant;
    icon?: string;
    url?: string;
    new_tab?: boolean;
    title?: string;
    class?: string;
}

export interface DividerBarItem {
    id: string;
    type: 'divider';
}

export interface GroupBarItem {
    id: string;
    type: 'group';
    label: string;
    icon?: string;
    url?: string;
    new_tab?: boolean;
    class?: string;
    items: MenuItem[];
}

export type MenuItem = LinkBarItem | ActionBarItem | BadgeBarItem | DividerBarItem | GroupBarItem;

export interface Localization {
    site_handle: string;
    site_name: string;
    locale: string;
    short_locale: string;
    is_current: boolean;
    is_origin: boolean;
    url?: string;
    status?: string;
    localized_status?: string;
    published?: boolean;
    edit_url?: string;
    update_url?: string;
}

export interface EntryPayload {
    type: 'entry' | 'term';
    status: string;
    localized_status: string;
    short_locale: string;
    short_site_label: string | null;
    new_tab: boolean;
    show_edit: boolean;
    show_publish_toggle: boolean;
    show_site_switcher: boolean;
    localizations: Localization[];
}

export interface CacheMenuItem {
    id: string;
    type: 'static' | 'stache' | 'application' | 'image' | 'all';
    label: string;
    icon: string;
    url: string;
}

export interface CachePayload {
    label: string;
    static_enabled: boolean;
    clear_page_url: string | null;
    stats_url: string;
    items: CacheMenuItem[];
}

export interface FormattedCacheStats {
    stache: string;
    static: string;
    images: string | null;
    cache: string;
}

export interface UserPayload {
    name: string;
    initials: string;
    email: string;
    avatar: string | null;
    roles: string[];
    groups: string[];
    is_super: boolean;
    preferences: {
        theme: ThemePreference;
    };
    items: LinkBarItem[];
}

export interface BarLabels {
    admin_bar: string;
    edit: string;
    published: string;
    draft: string;
    click_to_publish: string;
    click_to_unpublish: string;
    switch_site: string;
    localizations: string;
    localizations_hint: string;
    create_localization: string;
    current_url: string;
    site_caches: string;
    cache_options: string;
    roles: string;
    groups: string;
    super_admin: string;
    clear_url_cache: string;
    clear_url_cache_hint: string;
    clear_all_caches: string;
    clear: string;
    hide_bar: string;
    show_bar: string;
    dismiss: string;
    action_failed: string;
    cache_clear_failed: string;
    entry_update_failed: string;
}

export interface AdminBarPayload {
    mode: 'minimal' | 'full';
    dir: 'ltr' | 'rtl';
    csrf_token: string;
    site: {
        handle: string;
        name: string;
        locale: string;
        short_locale: string;
        url: string;
    };
    items: {
        start: MenuItem[];
        end: MenuItem[];
    };
    entry: EntryPayload | null;
    cache: CachePayload | null;
    user: UserPayload | null;
    labels: BarLabels;
}

export interface UnauthorizedPayload {
    login?: string;
    labels?: {
        session_expired?: string;
        login?: string;
        dismiss?: string;
    };
}

export interface ActionResponse {
    message?: string;
    reload?: boolean;
}
