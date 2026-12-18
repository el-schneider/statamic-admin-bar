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

        return [
            'mode' => $this->builtInItems->resolvedMode(),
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
                'edit' => __('Edit'),
                'switch_site' => __('admin-bar::strings.switch_site'),
                'roles' => __('Roles'),
                'groups' => __('Groups'),
                'super_admin' => __('Super Admin'),
                'clear_current_page' => __('admin-bar::strings.clear_current_page'),
                'clear_all_type' => __('admin-bar::strings.clear_all_type'),
                'session_expired' => __('admin-bar::strings.session_expired'),
                'login' => __('Log in'),
                'dismiss' => __('admin-bar::strings.dismiss'),
            ],
        ];
    }
}
