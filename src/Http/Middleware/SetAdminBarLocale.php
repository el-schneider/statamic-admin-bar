<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Statamic\Facades\Preference;
use Symfony\Component\HttpFoundation\Response;

final class SetAdminBarLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        $preferred = Preference::get('locale');

        if (is_string($preferred) && $preferred !== '') {
            app()->setLocale(str_replace('-', '_', $preferred));
        }

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
