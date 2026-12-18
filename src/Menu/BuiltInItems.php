<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Menu;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\Support\Initials;
use Illuminate\Support\Arr;
use Statamic\Assets\AssetContainer as AssetContainerModel;
use Statamic\Entries\Collection as CollectionModel;
use Statamic\Entries\Entry;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blink;
use Statamic\Facades\Collection;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Preference;
use Statamic\Facades\Site as SiteFacade;
use Statamic\Facades\Taxonomy;
use Statamic\Fields\Blueprint;
use Statamic\Globals\GlobalSet as GlobalSetModel;
use Statamic\Sites\Site;
use Statamic\Taxonomies\Taxonomy as TaxonomyModel;
use Statamic\Taxonomies\Term;

final class BuiltInItems
{
    /** @var list<string> */
    private const array MODULES = [
        'home',
        'navigation',
        'edit',
        'publish_toggle',
        'site_switcher',
        'cache',
        'environment',
        'user',
    ];

    public function __construct(private readonly Access $access) {}

    public function isModuleEnabled(string $module, Bar $bar): bool
    {
        if (! in_array($module, self::MODULES, true) || $bar->isRemoved($module)) {
            return false;
        }

        $configModules = config('statamic.admin-bar.modules', []);
        if (is_array($configModules) && array_key_exists($module, $configModules)) {
            return (bool) $configModules[$module];
        }

        if ($module === 'navigation') {
            return $this->resolvedMode() === 'full';
        }

        return true;
    }

    public function resolvedMode(): string
    {
        $prefMode = $this->preference('admin_bar_mode');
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
                ->cpRoute('index')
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

        if ($entity === null || ! $context->user->can('view', $entity)) {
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

        $sites = SiteFacade::all()
            ->filter(static fn (Site $site): bool => $allowedSites->contains($site->handle()) && (bool) $context->user->can('view', $site));

        $currentSite = $context->site;
        $status = (string) $entity->status();
        $siteLabelPref = $this->preference('admin_bar_site_label', 'locale');

        $localizations = $sites->map(static function (Site $site) use ($entity, $currentSite, $context, $showEdit, $showPublish): array {
            $localized = $entity->in($site->handle());
            $canViewLocalized = $localized !== null && (bool) $context->user->can('view', $localized);

            $row = [
                'site_handle' => $site->handle(),
                'site_name' => $site->name(),
                'locale' => $site->locale(),
                'short_locale' => $site->shortLocale(),
                'is_current' => $site->handle() === $currentSite->handle(),
                'is_origin' => $localized !== null && $localized->isRoot(),
            ];

            if ($localized !== null && $canViewLocalized) {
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
            } elseif ($localized === null) {
                $row['status'] = 'missing';
                $row['localized_status'] = __('statamic-admin-bar::strings.missing');

                if ($showEdit && $context->user->can('edit', $entity)) {
                    $row['edit_url'] = $entity->editUrl();
                }
            }

            return $row;
        })->values()->all();

        return [
            'type' => $isEntry ? 'entry' : 'term',
            'status' => $status,
            'localized_status' => __(ucfirst($status)),
            'short_locale' => $currentSite->shortLocale(),
            'short_site_label' => $siteLabelPref === 'name' ? Initials::from($currentSite->name()) : null,
            'new_tab' => (bool) config('statamic.admin-bar.new_tab', true),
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

        $themePref = $this->preference('admin_bar_theme', 'system');
        $theme = in_array($themePref, ['light', 'dark', 'system'], true) ? $themePref : 'system';
        $newTab = (bool) config('statamic.admin-bar.new_tab', true);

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
                    'new_tab' => $newTab,
                ],
                [
                    'id' => 'user.edit',
                    'type' => 'link',
                    'label' => __('Edit User'),
                    'url' => $user->editUrl(),
                    'icon' => 'user',
                    'new_tab' => $newTab,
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
        $site = $context->site;
        $siteHandle = $site->handle();
        $canViewSite = (bool) $context->user->can('view', $site);
        $collections = Collection::all()
            ->filter(static fn (CollectionModel $collection): bool => (bool) $context->user->can('view', $collection));

        if ($collections->isEmpty()) {
            return;
        }

        $bar->group('collections', __('Collections'), function (Group $group) use ($collections, $site, $siteHandle, $canViewSite, $context): void {
            /** @var CollectionModel $collection */
            foreach ($collections as $collection) {
                $handle = $collection->handle();
                $inSite = $collection->sites()->contains($siteHandle) && $canViewSite;

                $group->group("collections.{$handle}", (string) $collection->title(), function (Group $sub) use ($collection, $handle, $site, $siteHandle, $inSite, $context): void {
                    if ($inSite && $context->user->can('create', [Entry::class, $collection, $site])) {
                        $blueprints = $collection->entryBlueprints()->reject->hidden();

                        /** @var Blueprint $blueprint */
                        foreach ($blueprints as $blueprint) {
                            $sub->link("collections.{$handle}.create.{$blueprint->handle()}", __('statamic-admin-bar::strings.create_entity', ['entity' => $blueprint->title()]))
                                ->cpRoute('collections.entries.create', [$collection, $siteHandle, 'blueprint' => $blueprint->handle()])
                                ->icon('plus-circle');
                        }

                        if ($blueprints->isNotEmpty()) {
                            $sub->divider();
                        }
                    }

                    $showParams = $inSite ? [$collection, 'site' => $siteHandle] : $collection;
                    $sub->link("collections.{$handle}.all", __('statamic-admin-bar::strings.all_entries'))
                        ->cpRoute('collections.show', $showParams);
                })->icon('folder');
            }
        })
            ->icon('folders')
            ->section('start')
            ->order(20);
    }

    private function registerTaxonomies(Bar $bar, Context $context): void
    {
        $site = $context->site;
        $siteHandle = $site->handle();
        $canViewSite = (bool) $context->user->can('view', $site);
        $taxonomies = Taxonomy::all()
            ->filter(static fn (TaxonomyModel $taxonomy): bool => (bool) $context->user->can('view', $taxonomy));

        if ($taxonomies->isEmpty()) {
            return;
        }

        $bar->group('taxonomies', __('Taxonomies'), function (Group $group) use ($taxonomies, $site, $siteHandle, $canViewSite, $context): void {
            /** @var TaxonomyModel $taxonomy */
            foreach ($taxonomies as $taxonomy) {
                $handle = $taxonomy->handle();
                $inSite = $taxonomy->sites()->contains($siteHandle) && $canViewSite;

                $group->group("taxonomies.{$handle}", (string) $taxonomy->title(), function (Group $sub) use ($taxonomy, $handle, $site, $siteHandle, $inSite, $context): void {
                    if ($inSite && $context->user->can('create', [Term::class, $taxonomy, $site])) {
                        $blueprints = $taxonomy->termBlueprints()->reject->hidden();

                        /** @var Blueprint $blueprint */
                        foreach ($blueprints as $blueprint) {
                            $sub->link("taxonomies.{$handle}.create.{$blueprint->handle()}", __('statamic-admin-bar::strings.create_entity', ['entity' => $blueprint->title()]))
                                ->cpRoute('taxonomies.terms.create', [$taxonomy, $siteHandle, 'blueprint' => $blueprint->handle()])
                                ->icon('plus-circle');
                        }

                        if ($blueprints->isNotEmpty()) {
                            $sub->divider();
                        }
                    }

                    $sub->link("taxonomies.{$handle}.all", __('statamic-admin-bar::strings.all_terms'))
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
        $site = $context->site;
        $siteHandle = $site->handle();
        $canViewSite = (bool) $context->user->can('view', $site);
        $globals = GlobalSet::all()
            ->filter(static fn (GlobalSetModel $global): bool => (bool) $context->user->can('view', $global));

        if ($globals->isEmpty()) {
            return;
        }

        $bar->group('globals', __('Globals'), function (Group $group) use ($globals, $siteHandle, $canViewSite): void {
            /** @var GlobalSetModel $global */
            foreach ($globals as $global) {
                $params = $canViewSite && $global->sites()->contains($siteHandle)
                    ? [$global->handle(), 'site' => $siteHandle]
                    : $global->handle();

                $group->link("globals.{$global->handle()}", (string) $global->title())
                    ->cpRoute('globals.variables.edit', $params)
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
            ->filter(static fn (AssetContainerModel $container): bool => (bool) $context->user->can('view', $container));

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
        $links = $this->preference('admin_bar_custom_links');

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
        if (preg_match('#^/(?![/\\\\])#', $url) === 1) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }

    private function preference(string $key, mixed $default = null): mixed
    {
        /** @var array<string, mixed> $all */
        $all = Blink::once('statamic-admin-bar-preferences', static fn (): array => Preference::all());

        return Arr::get($all, $key, $default);
    }
}
