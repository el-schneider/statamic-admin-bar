<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Middleware;

use Closure;
use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetAdminBarLocale
{
    public function __construct(private readonly Access $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->access->resolveUser()?->preferredLocale();

        if (is_string($locale) && $locale !== '') {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
