<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Statamic\Entries\Entry;
use Statamic\Facades\Data;
use Statamic\Facades\Site as SiteFacade;
use Statamic\Sites\Site;
use Statamic\Structures\Page;
use Statamic\Taxonomies\LocalizedTerm;

final class UrlResolver
{
    public function resolveUrl(Request $request): string
    {
        $candidate = $request->input('url');

        if (! is_string($candidate) || $candidate === '') {
            $candidate = $request->header('Referer');
        }

        if (is_string($candidate) && $candidate !== '' && $this->isAllowedUrl($candidate, $request)) {
            return $candidate;
        }

        return $request->url();
    }

    public function isAllowedUrl(string $url, Request $request): bool
    {
        $parsed = parse_url($url);

        if (! is_array($parsed)) {
            return false;
        }

        $scheme = $parsed['scheme'] ?? null;
        $host = $parsed['host'] ?? null;

        if ($scheme === null || $host === null) {
            return false;
        }

        if (! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return false;
        }

        $normalizedHost = strtolower($host);

        if ($normalizedHost === strtolower($request->getHost())) {
            return true;
        }

        return $this->configuredSiteHosts()->contains($normalizedHost);
    }

    public function resolveSite(string $url): Site
    {
        if ($site = SiteFacade::findByUrl($url)) {
            return $site;
        }

        // Fall back to path matching when accessed via an alternate host (e.g. Tailscale or reverse proxy).
        $path = $this->resolvePath($url);

        $matched = SiteFacade::all()
            ->sortByDesc(static fn (Site $site): int => strlen(parse_url($site->url(), PHP_URL_PATH) ?: '/'))
            ->first(static function (Site $site) use ($path): bool {
                $sitePath = rtrim((string) (parse_url($site->url(), PHP_URL_PATH) ?: '/'), '/');

                if ($sitePath === '') {
                    return true;
                }

                return $path === $sitePath || str_starts_with($path, $sitePath.'/');
            });

        return $matched ?? SiteFacade::default();
    }

    public function resolvePath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    public function resolveContent(string $url, ?Site $site = null): Entry|LocalizedTerm|null
    {
        $data = Data::findByRequestUrl($url);

        if ($data === null) {
            $site ??= $this->resolveSite($url);
            $uri = $this->relativeUriForSite($url, $site);
            $data = Data::findByUri($uri, $site->handle());
        }

        if ($data instanceof Page) {
            $data = $data->entry();
        }

        if ($data instanceof Entry || $data instanceof LocalizedTerm) {
            return $data;
        }

        return null;
    }

    private function relativeUriForSite(string $url, Site $site): string
    {
        $path = $this->resolvePath($url);
        $sitePath = rtrim((string) (parse_url($site->url(), PHP_URL_PATH) ?: '/'), '/');

        if ($sitePath !== '' && ($path === $sitePath || str_starts_with($path, $sitePath.'/'))) {
            $path = substr($path, strlen($sitePath));
        }

        $trimmed = rtrim($path, '/');

        return $trimmed === '' ? '/' : $trimmed;
    }

    /**
     * @return Collection<int, string>
     */
    private function configuredSiteHosts(): Collection
    {
        return SiteFacade::all()
            ->map(function (Site $site): ?string {
                $host = parse_url($site->absoluteUrl(), PHP_URL_HOST);

                return is_string($host) && $host !== '' ? strtolower($host) : null;
            })
            ->filter()
            ->values();
    }
}
