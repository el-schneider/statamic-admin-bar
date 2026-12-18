<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\Support\Initials;
use Statamic\Assets\AssetContainer as AssetContainerModel;
use Statamic\Entries\Collection as CollectionModel;
use Statamic\Entries\Entry;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Collection;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Preference;
use Statamic\Facades\Site as SiteFacade;
use Statamic\Facades\Taxonomy;
use Statamic\Fields\Blueprint;
use Statamic\Globals\GlobalSet as GlobalSetModel;
use Statamic\Sites\Site;
use Statamic\Taxonomies\Taxonomy as TaxonomyModel;

final class BuiltInItems
{
    /** @var array<string, bool> */
    private const array MINIMAL_DEFAULTS = [
        'home' => true,
        'navigation' => false,
        'edit' => true,
        'publish_toggle' => true,
        'site_switcher' => true,
        'cache' => true,
        'environment' => true,
        'user' => true,
    ];

    /** @var array<string, bool> */
    private const array FULL_DEFAULTS = [
        'home' => true,
        'navigation' => true,
        'edit' => true,
        'publish_toggle' => true,
        'site_switcher' => true,
        'cache' => true,
        'environment' => true,
        'user' => true,
    ];

    public function __construct(private readonly Access $access) {}

    public function isModuleEnabled(string $module, Bar $bar): bool
    {
        if ($bar->isRemoved($module)) {
            return false;
        }

        $prefModules = Preference::get('admin_bar_modules');
        if (is_array($prefModules) && array_key_exists($module, $prefModules)) {
            return (bool) $prefModules[$module];
        }

        $configModules = config('statamic.admin-bar.modules', []);
        if (is_array($configModules) && array_key_exists($module, $configModules)) {
            return (bool) $configModules[$module];
        }

        $mode = $this->resolvedMode();
        $defaults = $mode === 'full' ? self::FULL_DEFAULTS : self::MINIMAL_DEFAULTS;

        return $defaults[$module] ?? false;
    }

    public function resolvedMode(): string
    {
        $prefMode = Preference::get('admin_bar_mode');
        if (is_string($prefMode) && in_array($prefMode, ['minimal', 'full'], true)) {
            return $prefMode;
        }

        $configMode = config('statamic.admin-bar.mode', 'minimal');

        return $configMode === 'full' ? 'full' : 'minimal';
    }

    public function registerItems(Bar $bar, Context $context): void
    {
        if ($this->isModuleEnabled('home', $bar)) {
            $bar->link('home', __('Control Panel'))
                ->url($this->cpStartUrl())
                ->icon('home')
                ->section('start')
                ->order(10);
        }

        if ($this->isModuleEnabled('navigation', $bar)) {
            $this->registerCollections($bar, $context);
            $this->registerTaxonomies($bar, $context);
            $this->registerGlobals($bar, $context);
            $this->registerAssets($bar, $context);
        }

        $this->registerPreferenceLinks($bar);

        if ($this->isModuleEnabled('environment', $bar)) {
            $env = (string) config('app.env', 'production');
            $bar->badge('environment', ucfirst($env))
                ->variant($env === 'production' ? 'success' : 'warning')
                ->title(__('Environment'))
                ->section('end')
                ->order(80);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buildEntryPayload(Bar $bar, Context $context): ?array
    {
        $entity = $context->content;

        if ($entity === null) {
            return null;
        }

        $showEdit = $this->isModuleEnabled('edit', $bar);
        $showPublish = $this->isModuleEnabled('publish_toggle', $bar);
        $showSwitcher = $this->isModuleEnabled('site_switcher', $bar);

        if (! $showEdit && ! $showPublish && ! $showSwitcher) {
            return null;
        }

        $isEntry = $entity instanceof Entry;
        $allowedSites = $isEntry
            ? $entity->collection()->sites()
            : $entity->taxonomy()->sites();

        $sites = SiteFacade::authorized()
            ->filter(static fn (Site $site): bool => $allowedSites->contains($site->handle()));

        $currentSite = $context->site;
        $status = (string) $entity->status();
        $siteLabelPref = Preference::get('admin_bar_site_label', 'locale');

        $localizations = $sites->map(function (Site $site) use ($entity, $isEntry, $currentSite, $context, $showEdit, $showPublish): array {
            $localized = $entity->in($site->handle());
            $origin = $isEntry ? ($entity->origin() ?? $entity) : $entity;
            $isOrigin = $localized !== null
                && $localized->locale().$localized->id() === $origin->locale().$origin->id();

            $row = [
                'site_handle' => $site->handle(),
                'site_name' => $site->name(),
                'locale' => $site->locale(),
                'short_locale' => $site->shortLocale(),
                'is_current' => $site->handle() === $currentSite->handle(),
                'is_origin' => $isOrigin,
            ];

            if ($localized !== null) {
                $locStatus = (string) $localized->status();
                $row['url'] = $localized->absoluteUrl();
                $row['status'] = $locStatus;
                $row['localized_status'] = __(ucfirst($locStatus));
                $row['published'] = $localized instanceof Entry ? $localized->published() : true;

                if ($showEdit && $context->user->can('edit', $localized)) {
                    $row['edit_url'] = $localized->editUrl();
                }

                if ($showPublish && $localized instanceof Entry && $context->user->can('edit', $localized) && $context->user->can('publish', $localized)) {
                    $row['update_url'] = route('statamic.admin-bar.entry.update', ['id' => $localized->id()]);
                }
            } else {
                $row['status'] = 'missing';
                $row['localized_status'] = __('admin-bar::strings.missing');

                if ($showEdit && $context->user->can('edit', $entity)) {
                    $row['edit_url'] = $entity->editUrl();
                }
            }

            return $row;
        })->values()->all();

        return [
            'type' => $isEntry ? 'entry' : 'term',
            'status' => $status,
            'localized_status' => $status === 'missing' ? __('admin-bar::strings.missing') : __(ucfirst($status)),
            'short_locale' => $currentSite->shortLocale(),
            'short_site_label' => $siteLabelPref === 'name' ? Initials::from($currentSite->name()) : null,
            'show_edit' => $showEdit,
            'show_publish_toggle' => $showPublish && $isEntry,
            'show_site_switcher' => $showSwitcher && count($localizations) > 1,
            'localizations' => $localizations,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buildCachePayload(Bar $bar, Context $context): ?array
    {
        if (! $this->isModuleEnabled('cache', $bar)) {
            return null;
        }

        if (! $context->user->can('access cache utility')) {
            return null;
        }

        $staticEnabled = $this->access->isStaticCachingEnabled();
        $items = [];

        if ($staticEnabled) {
            $items[] = [
                'id' => 'static',
                'type' => 'static',
                'label' => __('Static Page Cache'),
                'icon' => 'file-text',
                'url' => route('statamic.admin-bar.cache.clear', ['type' => 'static']),
                'supports_current_page' => true,
            ];
        }

        $items[] = [
            'id' => 'stache',
            'type' => 'stache',
            'label' => __('Content Stache'),
            'icon' => 'database',
            'url' => route('statamic.admin-bar.cache.clear', ['type' => 'stache']),
            'supports_current_page' => false,
        ];

        $items[] = [
            'id' => 'application',
            'type' => 'application',
            'label' => __('Application Cache'),
            'icon' => 'layers',
            'url' => route('statamic.admin-bar.cache.clear', ['type' => 'application']),
            'supports_current_page' => false,
        ];

        $items[] = [
            'id' => 'image',
            'type' => 'image',
            'label' => __('Image Cache'),
            'icon' => 'image',
            'url' => route('statamic.admin-bar.cache.clear', ['type' => 'image']),
            'supports_current_page' => false,
        ];

        $items[] = [
            'id' => 'all',
            'type' => 'all',
            'label' => __('Clear All'),
            'icon' => 'trash-2',
            'url' => route('statamic.admin-bar.cache.clear', ['type' => 'all']),
            'supports_current_page' => false,
        ];

        return [
            'label' => __('Cache'),
            'static_enabled' => $staticEnabled,
            'clear_page_label' => __('admin-bar::strings.clear_current_page'),
            'clear_page_url' => $staticEnabled ? route('statamic.admin-bar.cache.clear', ['type' => 'static']) : null,
            'stats_url' => route('statamic.admin-bar.cache.stats'),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buildUserPayload(Bar $bar, Context $context): ?array
    {
        if (! $this->isModuleEnabled('user', $bar)) {
            return null;
        }

        $user = $context->user;
        $name = (string) ($user->name() ?: $user->email());
        $avatar = $user->avatar();
        $avatarUrl = is_string($avatar) && $avatar !== '' ? $avatar : null;

        $themePref = Preference::get('admin_bar_theme', Preference::get('admin_bar_dark_mode', 'system'));
        $theme = in_array($themePref, ['light', 'dark', 'system'], true) ? $themePref : 'system';

        return [
            'name' => $name,
            'initials' => Initials::from($name),
            'email' => (string) $user->email(),
            'avatar' => $avatarUrl,
            'roles' => $user->roles()->map(static fn ($role): string => (string) $role->title())->values()->all(),
            'groups' => $user->groups()->map(static fn ($group): string => (string) $group->title())->values()->all(),
            'is_super' => $user->isSuper(),
            'preferences' => [
                'theme' => $theme,
            ],
            'items' => [
                [
                    'id' => 'user.preferences',
                    'type' => 'link',
                    'label' => __('Preferences'),
                    'url' => cp_route('preferences.user.edit'),
                    'icon' => 'settings',
                    'new_tab' => (bool) config('statamic.admin-bar.new_tab', true),
                ],
                [
                    'id' => 'user.edit',
                    'type' => 'link',
                    'label' => __('Edit User'),
                    'url' => $user->editUrl(),
                    'icon' => 'user',
                    'new_tab' => (bool) config('statamic.admin-bar.new_tab', true),
                ],
                [
                    'id' => 'user.logout',
                    'type' => 'link',
                    'label' => __('Logout'),
                    'url' => cp_route('logout'),
                    'icon' => 'log-out',
                    'new_tab' => false,
                    'class' => 'destructive',
                ],
            ],
        ];
    }

    private function registerCollections(Bar $bar, Context $context): void
    {
        $siteHandle = $context->site->handle();
        $collections = Collection::all()
            ->filter(static fn (CollectionModel $collection): bool => (bool) $context->user->can("view {$collection->handle()} entries"));

        if ($collections->isEmpty()) {
            return;
        }

        $bar->group('collections', __('Collections'), function (Group $group) use ($collections, $siteHandle, $context): void {
            /** @var CollectionModel $collection */
            foreach ($collections as $collection) {
                $handle = $collection->handle();

                $group->group("collections.{$handle}", (string) $collection->title(), function (Group $sub) use ($collection, $handle, $siteHandle, $context): void {
                    if ($context->user->can("create {$handle} entries") && $collection->sites()->contains($siteHandle)) {
                        /** @var Blueprint $blueprint */
                        foreach ($collection->entryBlueprints() as $blueprint) {
                            $sub->link("collections.{$handle}.create.{$blueprint->handle()}", __('admin-bar::strings.create_entity', ['entity' => $blueprint->title()]))
                                ->cpRoute('collections.entries.create', [$collection, $siteHandle, 'blueprint' => $blueprint->handle()])
                                ->icon('plus-circle');
                        }

                        $sub->divider();
                    }

                    $sub->link("collections.{$handle}.all", __('admin-bar::strings.all_entries'))
                        ->cpRoute('collections.show', [$collection, 'site' => $siteHandle]);
                })->icon('folder');
            }
        })
            ->icon('folders')
            ->section('start')
            ->order(20);
    }

    private function registerTaxonomies(Bar $bar, Context $context): void
    {
        $siteHandle = $context->site->handle();
        $taxonomies = Taxonomy::all()
            ->filter(static fn (TaxonomyModel $taxonomy): bool => (bool) $context->user->can("view {$taxonomy->handle()} terms"));

        if ($taxonomies->isEmpty()) {
            return;
        }

        $bar->group('taxonomies', __('Taxonomies'), function (Group $group) use ($taxonomies, $siteHandle, $context): void {
            /** @var TaxonomyModel $taxonomy */
            foreach ($taxonomies as $taxonomy) {
                $handle = $taxonomy->handle();

                $group->group("taxonomies.{$handle}", (string) $taxonomy->title(), function (Group $sub) use ($taxonomy, $handle, $siteHandle, $context): void {
                    if ($context->user->can("create {$handle} terms") && $taxonomy->sites()->contains($siteHandle)) {
                        /** @var Blueprint $blueprint */
                        foreach ($taxonomy->termBlueprints() as $blueprint) {
                            $sub->link("taxonomies.{$handle}.create.{$blueprint->handle()}", __('admin-bar::strings.create_entity', ['entity' => $blueprint->title()]))
                                ->cpRoute('taxonomies.terms.create', [$taxonomy, $siteHandle, 'blueprint' => $blueprint->handle()])
                                ->icon('plus-circle');
                        }

                        $sub->divider();
                    }

                    $sub->link("taxonomies.{$handle}.all", __('admin-bar::strings.all_terms'))
                        ->cpRoute('taxonomies.show', $taxonomy);
                })->icon('tag');
            }
        })
            ->icon('tags')
            ->section('start')
            ->order(30);
    }

    private function registerGlobals(Bar $bar, Context $context): void
    {
        $siteHandle = $context->site->handle();
        $globals = GlobalSet::all()
            ->filter(static fn (GlobalSetModel $global): bool => (bool) $context->user->can("edit {$global->handle()} globals"));

        if ($globals->isEmpty()) {
            return;
        }

        $bar->group('globals', __('Globals'), function (Group $group) use ($globals, $siteHandle): void {
            /** @var GlobalSetModel $global */
            foreach ($globals as $global) {
                $url = $global->sites()->contains($siteHandle)
                    ? cp_route('globals.variables.edit', [$global->handle(), 'site' => $siteHandle])
                    : cp_route('globals.variables.edit', $global->handle());

                $group->link("globals.{$global->handle()}", (string) $global->title())
                    ->url($url)
                    ->icon('globe');
            }
        })
            ->icon('globe')
            ->section('start')
            ->order(40);
    }

    private function registerAssets(Bar $bar, Context $context): void
    {
        $containers = AssetContainer::all()
            ->filter(static fn (AssetContainerModel $container): bool => (bool) $context->user->can("view {$container->handle()} assets"));

        if ($containers->isEmpty()) {
            return;
        }

        if ($containers->count() === 1) {
            /** @var AssetContainerModel $container */
            $container = $containers->first();
            $bar->link('assets', (string) $container->title())
                ->cpRoute('assets.browse.show', $container->handle())
                ->icon('image')
                ->section('start')
                ->order(50);

            return;
        }

        $bar->group('assets', __('Assets'), function (Group $group) use ($containers): void {
            /** @var AssetContainerModel $container */
            foreach ($containers as $container) {
                $group->link("assets.{$container->handle()}", (string) $container->title())
                    ->cpRoute('assets.browse.show', $container->handle())
                    ->icon('folder');
            }
        })
            ->icon('image')
            ->section('start')
            ->order(50);
    }

    private function registerPreferenceLinks(Bar $bar): void
    {
        $links = Preference::get('admin_bar_custom_links');

        if (! is_array($links)) {
            return;
        }

        foreach (array_values($links) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));
            $url = trim((string) ($row['url'] ?? ''));

            if ($label === '' || $url === '' || ! $this->isSafeLinkUrl($url)) {
                continue;
            }

            $bar->link('custom.'.$index, $label)
                ->url($url)
                ->icon('external-link')
                ->newTab((bool) ($row['new_tab'] ?? true))
                ->section('start')
                ->order(60 + $index);
        }
    }

    private function isSafeLinkUrl(string $url): bool
    {
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }

    private function cpStartUrl(): string
    {
        $startPage = Preference::get('start_page', config('statamic.cp.start_page', 'dashboard'));
        $startPage = is_string($startPage) ? trim($startPage, '/') : 'dashboard';
        $cpBase = rtrim(cp_route('index'), '/');

        return $startPage === '' ? $cpBase : $cpBase.'/'.$startPage;
    }
}
