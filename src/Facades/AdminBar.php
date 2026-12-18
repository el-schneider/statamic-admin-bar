<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Facades;

use Closure;
use ElSchneider\StatamicAdminBar\AdminBarManager;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use ElSchneider\StatamicAdminBar\Menu\Context;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void extend(Closure $callback)
 * @method static void clearExtensions()
 * @method static Bar buildBar(Context $context)
 * @method static array<string, mixed> payload(Context $context)
 *
 * @see AdminBarManager
 */
final class AdminBar extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AdminBarManager::class;
    }
}
