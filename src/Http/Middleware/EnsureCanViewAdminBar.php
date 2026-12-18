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
        if (! $this->access->isEnabled()) {
            if ($this->access->hasHintCookie($request)) {
                $this->access->forgetHintCookie();
            }

            return $request->isMethod('GET')
                ? response()->noContent()->header('Cache-Control', 'private, no-store')
                : response()->json(['error' => 'Forbidden'], 403);
        }

        $user = $this->access->resolveUser();

        if ($user === null) {
            return response()->json([
                'login' => $this->access->loginUrl(),
                'labels' => [
                    'session_expired' => __('statamic-admin-bar::strings.session_expired'),
                    'login' => __('Log in'),
                    'dismiss' => __('statamic-admin-bar::strings.dismiss'),
                ],
            ], 403)->header('Cache-Control', 'private, no-store');
        }

        if (! $this->access->canView($user)) {
            if ($this->access->hasHintCookie($request)) {
                $this->access->forgetHintCookie();
            }

            // Logged-in user without access or with bar disabled: silently hide on data fetch.
            return $request->isMethod('GET') && $request->routeIs('statamic.admin-bar.data')
                ? response()->noContent()->header('Cache-Control', 'private, no-store')
                : response()->json(['error' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
