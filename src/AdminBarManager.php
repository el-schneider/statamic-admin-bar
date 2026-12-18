<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use Closure;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use ElSchneider\StatamicAdminBar\Menu\BuiltInItems;
use ElSchneider\StatamicAdminBar\Menu\Context;

final class AdminBarManager
{
    /** @var list<Closure(Bar, Context): void> */
    private array $extensions = [];

    public function __construct(private readonly BuiltInItems $builtInItems) {}

    /**
     * @param  Closure(Bar, Context): void  $callback
     */
    public function extend(Closure $callback): void
    {
        $this->extensions[] = $callback;
    }

    public function clearExtensions(): void
    {
        $this->extensions = [];
    }

    public function buildBar(Context $context): Bar
    {
        $bar = new Bar;

        $this->builtInItems->registerItems($bar, $context);

        foreach ($this->extensions as $extension) {
            $extension($bar, $context);
        }

        return $bar;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Context $context): array
    {
        $bar = $this->buildBar($context);
        $items = $bar->resolve($context);
        $locale = app()->getLocale();
        $isRtl = str_starts_with(strtolower($locale), 'ar') || str_starts_with(strtolower($locale), 'he') || str_starts_with(strtolower($locale), 'fa');

        return [
            'mode' => $this->builtInItems->resolvedMode(),
            'dir' => $isRtl ? 'rtl' : 'ltr',
            'csrf_token' => csrf_token(),
            'site' => [
                'handle' => $context->site->handle(),
                'name' => $context->site->name(),
                'locale' => $context->site->locale(),
                'short_locale' => $context->site->shortLocale(),
                'url' => $context->site->absoluteUrl(),
            ],
            'items' => $items,
            'entry' => $this->builtInItems->buildEntryPayload($bar, $context),
            'cache' => $this->builtInItems->buildCachePayload($bar, $context),
            'user' => $this->builtInItems->buildUserPayload($bar, $context),
            'labels' => [
                'admin_bar' => __('statamic-admin-bar::strings.admin_bar'),
                'edit' => __('Edit'),
                'published' => __('Published'),
                'draft' => __('Draft'),
                'click_to_publish' => __('statamic-admin-bar::strings.click_to_publish'),
                'click_to_unpublish' => __('statamic-admin-bar::strings.click_to_unpublish'),
                'switch_site' => __('statamic-admin-bar::strings.switch_site'),
                'localizations' => __('statamic-admin-bar::strings.localizations'),
                'localizations_hint' => __('statamic-admin-bar::strings.localizations_hint'),
                'create_localization' => __('statamic-admin-bar::strings.create_localization'),
                'current_url' => __('statamic-admin-bar::strings.current_url'),
                'site_caches' => __('statamic-admin-bar::strings.site_caches'),
                'cache_options' => __('statamic-admin-bar::strings.cache_options'),
                'roles' => __('Roles'),
                'groups' => __('Groups'),
                'super_admin' => __('Super Admin'),
                'clear_url_cache' => __('statamic-admin-bar::strings.clear_url_cache'),
                'clear_url_cache_hint' => __('statamic-admin-bar::strings.clear_url_cache_hint'),
                'clear_all_caches' => __('statamic-admin-bar::strings.clear_all_caches'),
                'clear' => __('statamic-admin-bar::strings.clear'),
                'hide_bar' => __('statamic-admin-bar::strings.hide_bar'),
                'show_bar' => __('statamic-admin-bar::strings.show_bar'),
                'dismiss' => __('statamic-admin-bar::strings.dismiss'),
                'action_failed' => __('statamic-admin-bar::strings.action_failed'),
                'cache_clear_failed' => __('statamic-admin-bar::strings.cache_clear_failed'),
                'entry_update_failed' => __('statamic-admin-bar::strings.entry_update_failed'),
            ],
        ];
    }
}
