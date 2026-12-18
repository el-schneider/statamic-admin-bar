<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Middleware;

use Closure;
use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCanViewAdminBar
{
    public function __construct(private readonly Access $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->access->canView()) {
            return response()->json([
                'login' => $this->access->loginUrl(),
                'labels' => [
                    'session_expired' => __('admin-bar::strings.session_expired'),
                    'login' => __('Log in'),
                    'dismiss' => __('admin-bar::strings.dismiss'),
                ],
            ], 403);
        }

        return $next($request);
    }
}
