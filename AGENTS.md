# AGENTS.md

## Workflow

- `composer check` runs `pun format --test`, `pun lint`, `pun analyse` (PHPStan level 8), and `pest`.
- `npm run check`, `npm run types:check`, `npm test`, and `npm run build` run Vite+ (`vp check`, `vue-tsc`, `vp test`, `vp build`).
- `resources/dist/` is generated and committed; CI fails if it differs from a fresh build. `CHANGELOG.md` is written by the release workflow.
- Sandboxes are machine-specific and live in an untracked `AGENTS.local.md` here or in a parent directory.

## Invariants

- Zero overhead for non-CP visitors: uncached sites emit empty HTML; statically cached sites emit only a user-agnostic cookie-gated boot script so visitors without the hint cookie download no JS/CSS and make no PHP requests.
- Never inject into CP routes, `/!/` action routes, Live Preview responses (`X-Statamic-Live-Preview` / Live Preview token), or SSG runs.
- Every action route under `routes/actions.php` must pass `EnsureCanViewAdminBar` plus resource-level authorization (`edit`/`publish` policies on entries, `access cache utility` on cache routes, item `can()`/`when()` on custom actions).
- All frontend styling runs inside Shadow DOM with `@theme inline` pixel tokens; Reka UI portals must target the shadow-scoped portal container.

## Gotchas

- Statamic does not bind `Statamic\Preferences\Preferences` as a container singleton. Register preference extensions on `Preference::getFacadeRoot()`, not `$this->app->make(Preferences::class)`.
- `Data::findByRequestUrl()` returns `Statamic\Structures\Page` for structured collections; unwrap via `$data->entry()`.
- `InjectAdminBar` belongs on the `statamic.web` middleware group so it runs inside `Statamic\StaticCaching\Middleware\Cache` and cached HTML includes the boot snippet.
- Tailwind v4 `@property --tw-*` declarations are ignored inside Shadow DOM; `resources/js/admin-bar.ts` hoists only `@property` rules to document scope while keeping all visual styles inside the shadow root.
- Cache utility permission in Statamic 6 is `access cache utility` (not `manage cache`).
- Per-route static cache invalidation must call `Cacher::invalidateUrls([$fullUrl])` so Statamic splits domain and path for multi-domain setups.
