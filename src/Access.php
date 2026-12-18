<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Statamic\Auth\User as StatamicUser;
use Statamic\Facades\Preference;
use Statamic\Facades\TwoFactor;
use Statamic\Facades\User;

final class Access
{
    private bool $ssgRunning = false;

    public function isEnabled(): bool
    {
        return (bool) config('statamic.admin-bar.enabled', true)
            && (bool) config('statamic.cp.enabled', true);
    }

    public function cpGuardName(): string
    {
        $guard = config('statamic.users.guards.cp', 'web');

        return is_string($guard) && $guard !== '' ? $guard : 'web';
    }

    public function resolveUser(?Authenticatable $user = null): ?StatamicUser
    {
        $authenticatable = $user ?? Auth::guard($this->cpGuardName())->user() ?? Auth::user();

        if (! $authenticatable instanceof Authenticatable) {
            return null;
        }

        $resolved = User::fromUser($authenticatable);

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

        if (
            TwoFactor::enabled()
            && $statamicUser->isTwoFactorAuthenticationRequired()
            && ! $statamicUser->hasEnabledTwoFactorAuthentication()
            && ! session()->has('statamic_impersonated_by')
        ) {
            return false;
        }

        return $this->isEnabledForUser($statamicUser);
    }

    /**
     * @return non-empty-string
     */
    public function cookieName(): string
    {
        $name = config('statamic.admin-bar.cookie', 'statamic_admin_bar');

        return is_string($name) && $name !== '' ? $name : 'statamic_admin_bar';
    }

    public function cookieDomain(): ?string
    {
        $domain = config('session.domain');

        return is_string($domain) && $domain !== '' ? $domain : null;
    }

    public function hasHintCookie(?Request $request = null): bool
    {
        $request ??= request();

        return $request->cookie($this->cookieName()) === '1';
    }

    public function queueHintCookie(): void
    {
        [$secure, $sameSite] = $this->cookieSecurityAttributes();

        Cookie::queue(cookie(
            name: $this->cookieName(),
            value: '1',
            minutes: 60 * 24 * 30,
            path: '/',
            domain: $this->cookieDomain(),
            secure: $secure,
            httpOnly: false,
            raw: false,
            sameSite: $sameSite,
        ));
    }

    public function forgetHintCookie(): void
    {
        [$secure, $sameSite] = $this->cookieSecurityAttributes();
        $domain = $this->cookieDomain();

        // Expire both configured session domain and host-only cookie if SESSION_DOMAIN changed.
        Cookie::queue(cookie(
            name: $this->cookieName(),
            value: '',
            minutes: -2628000,
            path: '/',
            domain: $domain,
            secure: $secure,
            httpOnly: false,
            raw: false,
            sameSite: $sameSite,
        ));

        if ($domain !== null) {
            Cookie::queue(cookie(
                name: $this->cookieName(),
                value: '',
                minutes: -2628000,
                path: '/',
                domain: null,
                secure: $secure,
                httpOnly: false,
                raw: false,
                sameSite: $sameSite,
            ));
        }
    }

    public function isStaticCachingEnabled(): bool
    {
        $strategy = config('statamic.static_caching.strategy');

        return is_string($strategy) && $strategy !== '' && $strategy !== 'null';
    }

    public function markSsgRunning(bool $running): void
    {
        $this->ssgRunning = $running;
    }

    public function isRunningSsg(): bool
    {
        if ($this->ssgRunning) {
            return true;
        }

        if (! app()->runningInConsole()) {
            return false;
        }

        $arguments = $_SERVER['argv'] ?? [];

        if (! is_array($arguments)) {
            return false;
        }

        return array_intersect($arguments, ['ssg:generate', 'statamic:ssg:generate']) !== [];
    }

    public function isLivePreview(?Request $request = null): bool
    {
        $request ??= request();

        if (! Request::hasMacro('isLivePreview')) {
            return false;
        }

        /** @var callable(): mixed $macro */
        $macro = [$request, 'isLivePreview'];

        return (bool) $macro();
    }

    public function loginUrl(): string
    {
        return cp_route('login');
    }

    /**
     * Resolve `admin_bar_enabled` against the specific user (not only `User::current()`),
     * because Laravel's Login event fires before SessionGuard updates the active user.
     */
    private function isEnabledForUser(StatamicUser $user): bool
    {
        if (method_exists($user, 'getPreference')) {
            $userPref = $user->getPreference('admin_bar_enabled');
            if ($userPref !== null) {
                return (bool) $userPref;
            }
        }

        foreach ($user->roles() as $role) {
            $rolePref = $role->getPreference('admin_bar_enabled');
            if ($rolePref !== null) {
                return (bool) $rolePref;
            }
        }

        return (bool) (Preference::default()->get('admin_bar_enabled') ?? true);
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function cookieSecurityAttributes(): array
    {
        $sameSite = config('session.same_site', 'lax');
        $sameSite = is_string($sameSite) && $sameSite !== '' ? $sameSite : 'lax';

        $configuredSecure = config('session.secure');
        $secure = is_bool($configuredSecure) ? $configuredSecure : request()->isSecure();

        // Browsers reject SameSite=None without Secure; downgrade to Lax on plain HTTP.
        if (strtolower($sameSite) === 'none' && ! $secure) {
            $sameSite = 'lax';
        }

        return [$secure, $sameSite];
    }
}
