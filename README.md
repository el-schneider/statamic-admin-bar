![Statamic Admin Bar](images/ab_banner.png)

# Statamic Admin Bar

A frontend admin bar for Statamic 6. Jump to the active entry or term in the Control Panel, toggle publish status, switch sites, clear the static cache for the current page, and register custom links or server actions.

## Requirements

- PHP 8.3+
- Statamic 6.14+

## Installation

```bash
composer require el-schneider/statamic-admin-bar
```

The bar injects automatically after the opening `<body>` tag on frontend HTML responses. No template changes are required.

If you prefer manual placement, set `'auto_inject' => false` in `config/statamic/admin-bar.php` and add the Antlers tag or Blade directive after `<body>`:

```antlers
{{ admin_bar }}
```

```blade
@adminBar
```

## Permissions

Users see the bar when they have both `access cp` and `view admin bar` permissions (or are super admins). Cache actions require Statamic's `access cache utility` permission. Entry edit and publish actions respect collection policies (`edit` and `publish`).

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=statamic-admin-bar-config
```

By default the bar runs in `minimal` mode: Control Panel home, Edit, Publish toggle, Multi-site switcher, Cache menu (with 1-click per-route static cache clear), Environment badge, and User menu. Switch `'mode' => 'full'` in `config/statamic/admin-bar.php` (or in Control Panel Preferences under the **Admin Bar** tab) to include Collections, Taxonomies, Globals, and Assets dropdowns.

Individual built-in modules can be toggled under `modules`: `home`, `navigation`, `edit`, `publish_toggle`, `site_switcher`, `cache`, `environment`, `user`.

Non-technical editors and admins can also configure the bar per default, role, or user in the Control Panel under **Preferences -> Admin Bar**, including mode, theme (`system`, `light`, `dark`), short site label, and static custom links.

Editors can temporarily hide the bar for screenshots via the hide button on the right edge or by pressing `Alt+Shift+A`. Hidden state is saved in `localStorage` and can be restored from the small top-corner button or with `Alt+Shift+A`.

## Fixed headers

The bar sets `--admin-bar-height` on `:root` when visible. Offset fixed headers with:

```css
.site-header {
    top: var(--admin-bar-height, 0px);
}
```

## Static caching and SSG

- Uncached sites emit zero bytes for visitors who cannot view the admin bar.
- Half-measure and full-measure static caching emit a small cookie-gated boot script that checks for the `statamic_admin_bar=1` hint cookie (set on CP login, cleared on logout). Regular visitors download zero JS/CSS assets and trigger zero PHP requests.
- For strict CSP setups that disallow inline scripts on cached pages, set `'boot_script' => 'external'` in `config/statamic/admin-bar.php`.
- Live Preview responses and `statamic:ssg:generate` builds skip injection completely.

## Extending the admin bar

Register custom links, dropdown groups, badges, HTTP actions, or inline PHP actions from any `AppServiceProvider` or addon `ServiceProvider`:

```php
use ElSchneider\StatamicAdminBar\Facades\AdminBar;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use ElSchneider\StatamicAdminBar\Menu\Context;
use ElSchneider\StatamicAdminBar\Menu\Group;

AdminBar::extend(function (Bar $bar, Context $context): void {
    // Page-aware link
    $bar->link('analytics', 'Analytics')
        ->url('https://plausible.io/example.com?page=' . urlencode($context->path))
        ->icon('chart')
        ->after('home')
        ->can('view analytics');

    // Inline server-side action (no custom route or controller required)
    $bar->action('purge-cdn', 'Purge CDN')
        ->handle(function (Context $context): string {
            Cdn::purge($context->url);

            return 'CDN cache purged for ' . $context->path;
        })
        ->can('access cache utility')
        ->reload();

    // Dropdown group with nested items and dividers
    $bar->group('tools', 'Tools', function (Group $group): void {
        $group->link('horizon', 'Horizon')->url('/horizon');
        $group->divider();
        $group->action('deploy', 'Deploy')->post(route('deploy.trigger'));
    });

    // Badge or indicator
    $bar->badge('release', 'v1')->variant('outline')->section('end');

    // Remove or modify built-in items by ID
    $bar->remove('environment');
});
```

`$context` provides `$user`, `$site`, `$url`, `$path`, `$content` (`Entry|LocalizedTerm|null`), `$context->entry()`, `$context->term()`, and `$request`.

Built-in item IDs: `home`, `collections`, `taxonomies`, `globals`, `assets` (or `navigation` for all four), `edit`, `publish_toggle`, `site_switcher`, `cache`, `environment`, `user`.

## License

MIT. See [LICENSE.md](LICENSE.md).
