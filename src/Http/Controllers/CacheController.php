<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Controllers;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\Support\UrlResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use League\Flysystem\FileAttributes;
use League\Flysystem\StorageAttributes;
use League\Glide\Server;
use Statamic\Facades\Stache;
use Statamic\Facades\StaticCache;
use Statamic\Http\Controllers\Controller;
use Statamic\StaticCaching\Cacher;
use Statamic\StaticCaching\Cachers\AbstractCacher;
use Statamic\Support\Str;

final class CacheController extends Controller
{
    public function __construct(
        private readonly Access $access,
        private readonly UrlResolver $urlResolver,
    ) {}

    public function stats(): JsonResponse
    {
        if (! $this->canManageCache()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json($this->formattedStats());
    }

    public function clear(Request $request, string $type): JsonResponse
    {
        if (! $this->canManageCache()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($type === 'all') {
            $this->clearStacheCache();
            $this->clearStaticCache();
            $this->clearApplicationCache();
            $this->clearImageCache();

            return response()->json([
                'message' => __('admin-bar::strings.all_caches_cleared_successfully'),
                'stats' => $this->formattedStats(),
            ]);
        }

        if ($type === 'static' && $request->filled('url')) {
            $rawUrl = $request->string('url')->toString();

            if (! $this->urlResolver->isAllowedUrl($rawUrl, $request)) {
                return response()->json(['error' => 'Invalid URL'], 422);
            }

            /** @var Cacher $cacher */
            $cacher = app(Cacher::class);
            $cacher->invalidateUrls([$rawUrl]);

            $displayPath = $this->urlResolver->resolvePath($rawUrl);

            return response()->json([
                'message' => __('admin-bar::strings.static_cache_cleared_for_url', ['url' => $displayPath]),
                'stats' => $this->formattedStats(),
            ]);
        }

        match ($type) {
            'stache' => $this->clearStacheCache(),
            'static' => $this->clearStaticCache(),
            'application' => $this->clearApplicationCache(),
            'image' => $this->clearImageCache(),
            default => null,
        };

        if (! in_array($type, ['stache', 'static', 'application', 'image'], true)) {
            return response()->json(['error' => 'Invalid cache type'], 400);
        }

        return response()->json([
            'message' => ucfirst((string) __('admin-bar::strings.cache_cleared_successfully', ['type' => $type])),
            'stats' => $this->formattedStats(),
        ]);
    }

    /**
     * @return array{stache: string, static: string, images: ?string, cache: string}
     */
    public function formattedStats(): array
    {
        $stache = $this->getStacheStats();
        $static = $this->getStaticCacheStats();
        $images = $this->getImageCacheStats();
        $appCache = $this->getApplicationCacheStats();

        return [
            'stache' => trans_choice('admin-bar::strings.stache_cache_stats', $stache['records'], [
                'records' => $stache['records'],
                'size' => $stache['size'] ?? '0 B',
            ]),
            'static' => trans_choice('admin-bar::strings.static_cache_stats', $static['count'], [
                'count' => $static['count'],
            ]),
            'images' => $images !== null
                ? trans_choice('admin-bar::strings.image_cache_stats', $images['count'], [
                    'count' => $images['count'],
                    'size' => $images['size'],
                ])
                : null,
            'cache' => (string) __('admin-bar::strings.application_cache_stats', [
                'driver' => ucfirst($appCache['driver']),
            ]),
        ];
    }

    private function canManageCache(): bool
    {
        $user = $this->access->resolveUser();

        return $user !== null && (bool) $user->can('access cache utility');
    }

    /**
     * @return array{records: int, size: ?string}
     */
    private function getStacheStats(): array
    {
        $size = Stache::fileSize();

        return [
            'records' => (int) Stache::fileCount(),
            'size' => $size ? Str::fileSizeForHumans($size) : null,
        ];
    }

    /**
     * @return array{driver: string}
     */
    private function getApplicationCacheStats(): array
    {
        $driver = (string) config('cache.default', 'file');
        $driver = $driver === 'statamic' ? 'file (statamic)' : $driver;

        return ['driver' => $driver];
    }

    /**
     * @return array{count: int, size: string}|null
     */
    private function getImageCacheStats(): ?array
    {
        if (! (bool) config('statamic.admin-bar.image_cache_stats', true)) {
            return null;
        }

        /** @var Server $server */
        $server = app(Server::class);
        $count = 0;
        $bytes = 0;

        /** @var StorageAttributes $item */
        foreach ($server->getCache()->listContents('', true) as $item) {
            if ($item instanceof FileAttributes) {
                $count++;
                $bytes += (int) ($item->fileSize() ?? 0);
            }
        }

        return [
            'count' => $count,
            'size' => Str::fileSizeForHumans($bytes),
        ];
    }

    /**
     * @return array{enabled: bool, strategy: string, count: int}
     */
    private function getStaticCacheStats(): array
    {
        $strategy = config('statamic.static_caching.strategy');
        $enabled = is_string($strategy) && $strategy !== '' && $strategy !== 'null';
        $cacher = StaticCache::driver();

        $count = $cacher instanceof AbstractCacher
            ? (int) $cacher->getDomains()->sum(static fn (string $domain): int => $cacher->getUrls($domain)->count())
            : $cacher->getUrls()->count();

        return [
            'enabled' => $enabled,
            'strategy' => $enabled ? $strategy : (string) __('Disabled'),
            'count' => $count,
        ];
    }

    private function clearStacheCache(): void
    {
        Stache::refresh();
    }

    private function clearStaticCache(): void
    {
        StaticCache::flush();
    }

    private function clearApplicationCache(): void
    {
        Artisan::call('cache:clear');
    }

    private function clearImageCache(): void
    {
        Artisan::call('statamic:glide:clear');
    }
}
