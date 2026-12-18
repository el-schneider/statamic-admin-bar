<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Support;

use ElSchneider\StatamicAdminBar\Menu\Context;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Statamic\Auth\User;
use Statamic\Entries\Entry;
use Statamic\Facades\Data;
use Statamic\Facades\Site as SiteFacade;
use Statamic\Sites\Site;
use Statamic\Structures\Page;
use Statamic\Taxonomies\LocalizedTerm;

final class UrlResolver
{
    public function resolveContext(Request $request, User $user): Context
    {
        $url = $this->resolveUrl($request);
        $site = $this->resolveSite($url);
        $path = $this->resolvePath($url);
        $content = $this->resolveContent($url, $site);

        return new Context(
            user: $user,
            site: $site,
            url: $url,
            path: $path,
            content: $content,
            request: $request,
        );
    }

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
        if (str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        $parsed = parse_url($url);

        if (! is_array($parsed)) {
            return false;
        }

        if (isset($parsed['user']) || isset($parsed['pass']) || isset($parsed['fragment'])) {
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
        $port = $parsed['port'] ?? null;

        if ($normalizedHost === strtolower($request->getHost())) {
            return $this->isAllowedPort($port, $request->getPort(), $scheme);
        }

        return $this->configuredSiteOrigins()->contains(
            static fn (array $origin): bool => $origin['host'] === $normalizedHost
                && ($port === null || $port === $origin['port']),
        );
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

        if (! is_string($path) || $path === '') {
            return '/';
        }

        return rawurldecode($path);
    }

    public function resolveContent(string $url, ?Site $site = null): Entry|LocalizedTerm|null
    {
        $decodedUrl = $this->decodeUrlPath($url);
        $data = Data::findByRequestUrl($decodedUrl);

        if ($data === null) {
            $site ??= $this->resolveSite($decodedUrl);
            $uri = $this->relativeUriForSite($decodedUrl, $site);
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

    private function decodeUrlPath(string $url): string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['path'])) {
            return $url;
        }

        $decodedPath = rawurldecode($parts['path']);

        if ($decodedPath === $parts['path']) {
            return $url;
        }

        $scheme = isset($parts['scheme']) ? $parts['scheme'].'://' : '';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $scheme.$host.$port.$decodedPath.$query;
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

    private function isAllowedPort(?int $port, int|string|null $requestPort, string $scheme): bool
    {
        if ($port === null) {
            return true;
        }

        $defaultPort = strtolower($scheme) === 'https' ? 443 : 80;
        $expectedPort = $requestPort !== null ? (int) $requestPort : $defaultPort;

        return $port === $expectedPort || $port === $defaultPort;
    }

    /**
     * @return Collection<int, array{host: string, port: ?int}>
     */
    private function configuredSiteOrigins(): Collection
    {
        return SiteFacade::all()
            ->map(static function (Site $site): ?array {
                $parsed = parse_url($site->absoluteUrl());
                if (! is_array($parsed) || ! is_string($parsed['host'] ?? null) || $parsed['host'] === '') {
                    return null;
                }

                return [
                    'host' => strtolower($parsed['host']),
                    'port' => $parsed['port'] ?? null,
                ];
            })
            ->filter()
            ->values();
    }
}
