<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Middleware;

use Closure;
use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SyncAdminBarCookie
{
    public function __construct(private readonly Access $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->access->canView()) {
            if (! $this->access->hasHintCookie($request)) {
                $this->access->queueHintCookie();
            }
        } elseif ($this->access->hasHintCookie($request)) {
            $this->access->forgetHintCookie();
        }

        return $response;
    }
}
