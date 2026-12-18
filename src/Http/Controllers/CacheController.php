<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Controllers;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\Support\UrlResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use League\Flysystem\FileAttributes;
use League\Glide\Server as GlideServer;
use Statamic\Facades\Stache;
use Statamic\Facades\StaticCache;
use Statamic\Http\Controllers\Controller;
use Statamic\Imaging\CachedImages;
use Statamic\StaticCaching\Cacher;
use Statamic\StaticCaching\Cachers\AbstractCacher;
use Statamic\Support\Str;
use Throwable;

final class CacheController extends Controller
{
    public function __construct(
        private readonly Access $access,
        private readonly UrlResolver $urlResolver,
    ) {}

    public function stats(): JsonResponse
    {
        return response()
            ->json($this->formattedStats())
            ->header('Cache-Control', 'private, no-store');
    }

    public function clear(Request $request, string $type): JsonResponse
    {
        if ($type === 'static' && $request->exists('url')) {
            return $this->clearSingleStaticUrl($request);
        }

        if ($type === 'static' && ! $this->access->isStaticCachingEnabled()) {
            return response()->json(['error' => 'Static caching is disabled'], 422);
        }

        $ok = match ($type) {
            'all' => $this->clearAllCaches(),
            'stache' => $this->clearStacheCache(),
            'static' => $this->clearStaticCache(),
            'application' => $this->clearApplicationCache(),
            'image' => $this->clearImageCache(),
            default => false,
        };

        if (! $ok) {
            return response()->json(['error' => __('statamic-admin-bar::strings.cache_clear_failed')], 500);
        }

        $message = $type === 'all'
            ? (string) __('statamic-admin-bar::strings.all_caches_cleared_successfully')
            : Str::ucfirst((string) __('statamic-admin-bar::strings.cache_cleared_successfully', [
                'type' => $this->localizedCacheName($type),
            ]));

        return response()->json(['message' => $message]);
    }

    private function clearSingleStaticUrl(Request $request): JsonResponse
    {
        if (! $this->access->isStaticCachingEnabled()) {
            return response()->json(['error' => 'Static caching is disabled'], 422);
        }

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        $rawUrl = $validated['url'];

        if (str_contains($rawUrl, '*') || ! $this->urlResolver->isAllowedUrl($rawUrl, $request)) {
            return response()->json(['error' => 'Invalid URL'], 422);
        }

        /** @var Cacher $cacher */
        $cacher = app(Cacher::class);
        $targetUrl = $cacher instanceof AbstractCacher
            ? $cacher->getUrl(Request::create($rawUrl))
            : $rawUrl;

        $cacher->invalidateUrls([$targetUrl]);

        $displayPath = $this->urlResolver->resolvePath($targetUrl);

        return response()->json([
            'message' => __('statamic-admin-bar::strings.static_cache_cleared_for_url', ['url' => $displayPath]),
        ]);
    }

    /**
     * @return array{stache: string, static: string, images: ?string, cache: string}
     */
    private function formattedStats(): array
    {
        $stache = $this->getStacheStats();
        $staticCount = $this->getStaticCacheCount();
        $images = $this->getImageCacheStats();
        $appCache = $this->getApplicationCacheStats();

        return [
            'stache' => trans_choice('statamic-admin-bar::strings.stache_cache_stats', $stache['records'], [
                'records' => $stache['records'],
                'size' => $stache['size'] ?? '0 B',
            ]),
            'static' => trans_choice('statamic-admin-bar::strings.static_cache_stats', $staticCount, [
                'count' => $staticCount,
            ]),
            'images' => $images !== null
                ? trans_choice('statamic-admin-bar::strings.image_cache_stats', $images['count'], [
                    'count' => $images['count'],
                    'size' => $images['size'],
                ])
                : null,
            'cache' => (string) __('statamic-admin-bar::strings.application_cache_stats', [
                'driver' => ucfirst($appCache['driver']),
            ]),
        ];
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

        try {
            if (class_exists(CachedImages::class)) {
                $summary = app(CachedImages::class)->summary();

                return [
                    'count' => (int) $summary['count'],
                    'size' => Str::fileSizeForHumans((int) $summary['size']),
                ];
            }

            /** @var GlideServer $glide */
            $glide = app(GlideServer::class);
            $count = 0;
            $size = 0;

            foreach ($glide->getCache()->listContents('', true) as $item) {
                if ($item instanceof FileAttributes) {
                    $count++;
                    $size += (int) ($item->fileSize() ?? 0);
                }
            }

            return [
                'count' => $count,
                'size' => Str::fileSizeForHumans($size),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function getStaticCacheCount(): int
    {
        $cacher = StaticCache::driver();

        return $cacher instanceof AbstractCacher
            ? (int) $cacher->getDomains()->sum(static fn (string $domain): int => $cacher->getUrls($domain)->count())
            : $cacher->getUrls()->count();
    }

    private function clearAllCaches(): bool
    {
        $stache = $this->clearStacheCache();
        $static = $this->clearStaticCache();
        $app = $this->clearApplicationCache();
        $image = $this->clearImageCache();

        return $stache && $static && $app && $image;
    }

    private function clearStacheCache(): bool
    {
        Stache::clear();

        return true;
    }

    private function clearStaticCache(): bool
    {
        StaticCache::flush();

        return true;
    }

    private function clearApplicationCache(): bool
    {
        return Artisan::call('cache:clear') === 0;
    }

    private function clearImageCache(): bool
    {
        return Artisan::call('statamic:glide:clear') === 0;
    }

    private function localizedCacheName(string $type): string
    {
        return match ($type) {
            'static' => (string) __('Static Page Cache'),
            'stache' => (string) __('Content Stache'),
            'application' => (string) __('Application Cache'),
            'image' => (string) __('Image Cache'),
            default => $type,
        };
    }
}
