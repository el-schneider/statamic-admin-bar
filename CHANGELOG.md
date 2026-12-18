# Changelog

## v1.0.0 - 2026-12-18

### Breaking

- Requires PHP 8.3+ and Statamic 6.14+. Statamic 5 support remains on the `legacy` branch.
- Defaults to `minimal` mode (Control Panel home, Edit, publish toggle, site switcher, cache menu, environment badge, user menu). Set `'mode' => 'full'` in `config/statamic/admin-bar.php` or in Preferences -> Admin Bar to include Collections, Taxonomies, Globals, and Assets dropdowns.

### What's new

- Auto-injects after `<body>` on frontend HTML responses with no template changes required; manual placement remains supported via `{{ admin_bar }}` and `@adminBar` (#8).
- Uses a cookie-gated boot loader on half- and full-measure static caching so anonymous visitors download zero JS/CSS assets and trigger zero PHP requests, with `'boot_script' => 'external'` for strict CSP setups.
- Skips injection completely during `statamic:ssg:generate` and Live Preview.
- Clears static cache for the current URL via Statamic 6 `Cacher::invalidateUrls()` from the `Clear URL cache` split button, alongside site-wide cache clearing and lazy-loaded cache stats.
- Adds `AdminBar::extend()` in PHP for page-aware links, nested groups, badges, dividers, HTTP actions, inline PHP `->handle()` actions, `->variant('destructive')`, ordering, and permission gates.
- Adds a Preferences -> Admin Bar tab in the Control Panel to configure mode, theme (`system`, `light`, `dark`), short site label, and custom links per default, role, or user.
- Adds a temporary hide/restore toggle (`Alt+Shift+A` or top-right corner button) stored in `localStorage`.
- Rebuilds the frontend on Vue 3, Reka UI v2, Tailwind CSS v4, and Shadow DOM, cutting the gzipped editor bundle by 45% with no external icon or font CDN requests.
- Completes all v1 strings across `en`, `de`, `ar`, `es`, `fr`, `ja`, and `zh_TW`.

### Security

- Enforces auth and collection/taxonomy/site policies per endpoint, checks ancestor `can()`/`when()` gates on inline actions, allowlists hosts on static cache clearing, and sanitizes custom SVG icons.

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.3.3...v1.0.0

## v0.3.3 - 2026-11-02

### Security

- Update bundled Axios to 1.20 for its published advisories (prototype pollution gadgets, header injection, proxy handling).
- Update Vue to 3.5.44.

### Maintenance

- Refresh npm and Composer dev dependencies and resolve the Composer lock against PHP 8.2.
- Drop the unused `orchestra/testbench` dev dependency.
- Rebuild assets when npm dependencies change; skip Husky hooks in the CI asset build.

## v0.3.1 - 2026-02-05

### Security

- Fix 8 npm security vulnerabilities (1 critical, 2 high, 4 moderate, 1 low):
  - **Critical:** `form-data` unsafe random function for boundary generation
  - **High:** `axios` SSRF/credential leakage and DoS via missing data size check
  - **High:** `glob` CLI command injection
  - **Moderate:** `esbuild`/`vite` dev server cross-origin request vulnerability
  - **Moderate:** `js-yaml` prototype pollution in merge
  - **Moderate:** `lodash` prototype pollution in `_.unset` and `_.omit`
  - **Low:** `brace-expansion` ReDoS
  

### Dependencies

- Update all npm packages to latest versions within semver ranges
- Rebuild production assets

## v0.3.0 - 2026-02-05

### What's new

- Statamic v6 support — the addon now works with both Statamic v5 and v6

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.2.1...v0.3.0

## v0.2.1 - 2025-06-05

### What's fixed

- accessing the avatar url no longer yields an error

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.2.0...v0.2.1

## v0.2.0 - 2025-02-16

### What's fixed

- Already logged in user can't see admin bar

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.1.9...v0.2.0

## v0.1.9 - 2025-02-16

### What's fixed

- an errounous `ray()` call
- formatting

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.1.8...v0.1.9

## v0.1.8 - 2025-02-16

### What's new

- User metadata in user menu
- Refined cache menu styling

### What's fixed

- Taxonomy term routes are now handled properly by the site switcher
- Site switcher now only shows items
  - for which user has authorization
  - which are enabled in the respective taxonomy/collection
  

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.1.7...v0.1.8

## v0.1.7 - 2025-02-15

### What's new

- Admin Bar is now displayed on mobile
- Space-aware hiding/showing of elements
- Refined site switcher
- Added a new preference option to choose whether the locale or site name is used in labels

**Full Changelog**: https://github.com/el-schneider/statamic-admin-bar/compare/v0.1.6...v0.1.7
