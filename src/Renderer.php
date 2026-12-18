<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;

final class Renderer
{
    public const string RENDERED_ATTRIBUTE = 'statamic_admin_bar_rendered';

    private const string DEFAULT_HEIGHT = '38px';

    public function __construct(private readonly Access $access) {}

    public function render(?Request $request = null): string
    {
        $request ??= request();

        if (! $this->access->isEnabled() || $this->access->isRunningSsg() || $this->access->isLivePreview($request)) {
            return '';
        }

        $staticCaching = $this->access->isStaticCachingEnabled();
        $canView = ! $staticCaching && $this->access->canView();

        if (! $staticCaching && ! $canView && ! $this->access->hasHintCookie($request)) {
            return '';
        }

        $request->attributes->set(self::RENDERED_ATTRIBUTE, true);

        $scriptUrl = $this->entryAssetUrl();
        $viteClientUrl = $this->viteClientUrl();

        if ($scriptUrl === null) {
            return '';
        }

        $config = [
            'src' => $scriptUrl,
            'viteClient' => $viteClientUrl,
            'endpoint' => '/!/statamic-admin-bar',
            'cookie' => $this->access->cookieName(),
            'cookieDomain' => $this->cookieDomain(),
            'requireCookie' => ! $canView,
            'height' => self::DEFAULT_HEIGHT,
        ];

        $json = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
        $nonceAttr = $this->nonceAttribute();

        // Self-contained IIFE: exits immediately with zero DOM/network overhead for visitors without the hint cookie.
        $js = <<<JS
(function(c){try{if(c.requireCookie&&!new RegExp('(?:^|;\\\\s*)'+c.cookie.replace(/[.*+?^$()|[\\]\\\\]/g,'\\\\$&')+'=1(?:;|$)').test(document.cookie))return;if(document.getElementById('statamic-admin-bar'))return;var h=c.height,t=null;try{h=localStorage.getItem('statamic-admin-bar-height')||c.height;t=localStorage.getItem('statamic-admin-bar-theme')}catch(e){}var d=t==='dark'||(t!=='light'&&typeof matchMedia==='function'&&matchMedia('(prefers-color-scheme:dark)').matches);document.documentElement.style.setProperty('--admin-bar-height',h);var el=document.createElement('div');el.id='statamic-admin-bar';el.dataset.endpoint=c.endpoint;el.dataset.cookie=c.cookie;if(c.cookieDomain)el.dataset.cookieDomain=c.cookieDomain;el.dataset.height=h;el.dataset.theme=d?'dark':'light';el.style.cssText='position:sticky;top:0;z-index:99999;height:'+h+';display:block;background:'+(d?'#09090b':'#ffffff')+';border-bottom:1px solid '+(d?'#27272a':'#e4e4e7');var mount=function(){if(!document.body){document.addEventListener('DOMContentLoaded',mount,{once:true});return}document.body.prepend(el);if(c.viteClient){var vc=document.createElement('script');vc.type='module';vc.src=c.viteClient;document.head.appendChild(vc)}var s=document.createElement('script');s.type='module';s.src=c.src;document.head.appendChild(s)};mount()}catch(e){}})({$json});
JS;

        return sprintf('<script data-statamic-admin-bar="boot"%s>%s</script>', $nonceAttr, $js);
    }

    public function hasRendered(Request $request): bool
    {
        return (bool) $request->attributes->get(self::RENDERED_ATTRIBUTE, false);
    }

    private function entryAssetUrl(): ?string
    {
        $hotFile = $this->hotFilePath();

        if (is_file($hotFile)) {
            $hotUrl = trim((string) file_get_contents($hotFile));

            return $hotUrl !== '' ? rtrim($hotUrl, '/').'/resources/js/admin-bar.ts' : null;
        }

        $manifestPath = $this->manifestPath();

        if (! is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        if (! is_array($manifest)) {
            return null;
        }

        $entry = $manifest['resources/js/admin-bar.ts'] ?? null;

        if (! is_array($entry) || ! is_string($entry['file'] ?? null)) {
            return null;
        }

        return '/vendor/statamic-admin-bar/build/'.ltrim($entry['file'], '/');
    }

    private function viteClientUrl(): ?string
    {
        $hotFile = $this->hotFilePath();

        if (! is_file($hotFile)) {
            return null;
        }

        $hotUrl = trim((string) file_get_contents($hotFile));

        return $hotUrl !== '' ? rtrim($hotUrl, '/').'/@vite/client' : null;
    }

    private function hotFilePath(): string
    {
        return __DIR__.'/../resources/dist/hot';
    }

    private function manifestPath(): string
    {
        $published = public_path('vendor/statamic-admin-bar/build/manifest.json');

        if (is_file($published)) {
            return $published;
        }

        return __DIR__.'/../resources/dist/build/manifest.json';
    }

    private function cookieDomain(): ?string
    {
        $domain = config('session.domain');

        return is_string($domain) && $domain !== '' ? $domain : null;
    }

    private function nonceAttribute(): string
    {
        $nonce = app(Vite::class)->cspNonce();

        if (! is_string($nonce) || $nonce === '') {
            return '';
        }

        return sprintf(' nonce="%s"', e($nonce));
    }
}
