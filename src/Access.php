<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Statamic\Auth\User as StatamicUser;
use Statamic\Facades\Preference;
use Statamic\Facades\User;
use Statamic\Tokens\Handlers\LivePreview as LivePreviewHandler;

final class Access
{
    public function isEnabled(): bool
    {
        return (bool) config('statamic.admin-bar.enabled', true)
            && (bool) config('statamic.cp.enabled', true);
    }

    public function resolveUser(?Authenticatable $user = null): ?StatamicUser
    {
        $resolved = $user !== null ? User::fromUser($user) : User::current();

        return $resolved instanceof StatamicUser ? $resolved : null;
    }

    public function canView(?Authenticatable $user = null): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $statamicUser = $this->resolveUser($user);

        if ($statamicUser === null) {
            return false;
        }

        if (! $statamicUser->can('access cp') || ! $statamicUser->can('view admin bar')) {
            return false;
        }

        return (bool) Preference::get('admin_bar_enabled', true);
    }

    /**
     * @return non-empty-string
     */
    public function cookieName(): string
    {
        $name = config('statamic.admin-bar.cookie', 'statamic_admin_bar');

        return is_string($name) && $name !== '' ? $name : 'statamic_admin_bar';
    }

    public function hasHintCookie(?Request $request = null): bool
    {
        $request ??= request();

        return $request->cookie($this->cookieName()) === '1';
    }

    public function queueHintCookie(): void
    {
        $secure = config('session.secure');
        $domain = config('session.domain');
        $sameSite = config('session.same_site', 'lax');

        Cookie::queue(cookie(
            name: $this->cookieName(),
            value: '1',
            minutes: 60 * 24 * 30,
            path: '/',
            domain: is_string($domain) && $domain !== '' ? $domain : null,
            secure: is_bool($secure) ? $secure : null,
            httpOnly: false,
            raw: false,
            sameSite: is_string($sameSite) ? $sameSite : 'lax',
        ));
    }

    public function forgetHintCookie(): void
    {
        $domain = config('session.domain');

        Cookie::queue(Cookie::forget(
            $this->cookieName(),
            '/',
            is_string($domain) && $domain !== '' ? $domain : null,
        ));
    }

    public function isStaticCachingEnabled(): bool
    {
        $strategy = config('statamic.static_caching.strategy');

        return is_string($strategy) && $strategy !== '' && $strategy !== 'null';
    }

    public function isRunningSsg(): bool
    {
        if (! app()->runningInConsole()) {
            return false;
        }

        $arguments = request()->server('argv');

        if (! is_array($arguments) || count($arguments) < 2) {
            return false;
        }

        return in_array($arguments[1], ['ssg:generate', 'statamic:ssg:generate'], true);
    }

    public function isLivePreview(?Request $request = null): bool
    {
        $request ??= request();

        if (! method_exists($request, 'statamicToken')) {
            return false;
        }

        $token = $request->statamicToken();

        return $token !== null && $token->handler() === LivePreviewHandler::class;
    }

    public function loginUrl(): string
    {
        return cp_route('login');
    }
}
