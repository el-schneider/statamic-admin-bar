<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;

final class Renderer
{
    private const string RENDERED_ATTRIBUTE = 'statamic_admin_bar_rendered';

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

        $hotUrl = $this->hotUrl();
        $scriptUrl = $this->entryAssetUrl('resources/js/admin-bar.ts', $hotUrl);

        if ($scriptUrl === null) {
            return '';
        }

        $request->attributes->set(self::RENDERED_ATTRIBUTE, true);

        // Never bake per-request CSP nonces into statically cached HTML.
        $nonce = $staticCaching ? null : $this->cspNonce();

        $config = [
            'src' => $scriptUrl,
            'viteClient' => $hotUrl !== null ? $hotUrl.'/@vite/client' : null,
            'endpoint' => route('statamic.admin-bar.data', [], false),
            'cookie' => $this->access->cookieName(),
            'cookieDomain' => $this->access->cookieDomain(),
            'requireCookie' => ! $canView,
            'height' => self::DEFAULT_HEIGHT,
            'nonce' => $nonce,
        ];

        if ($this->shouldUseExternalBootScript()) {
            $bootUrl = $this->entryAssetUrl('resources/js/boot.ts', $hotUrl);

            if ($bootUrl !== null) {
                return $this->renderExternalScript($bootUrl, $config);
            }
        }

        $json = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
        $nonceAttr = $nonce !== null ? sprintf(' nonce="%s"', e($nonce)) : '';

        // Self-contained IIFE: exits immediately with zero DOM/network overhead for visitors without the hint cookie.
        $js = <<<JS
(function(c){try{if(c.requireCookie&&!new RegExp('(?:^|;\\\\s*)'+c.cookie.replace(/[.*+?^$()|[\\]\\\\]/g,'\\\\$&')+'=1(?:;|$)').test(document.cookie))return;if(document.getElementById('statamic-admin-bar'))return;var h=c.height,t=null,col=false;try{var sh=localStorage.getItem('statamic-admin-bar-height');if(sh&&/^\\d+(?:\\.\\d+)?px$/.test(sh))h=sh;t=localStorage.getItem('statamic-admin-bar-theme');col=localStorage.getItem('statamic-admin-bar-collapsed')==='1'}catch(e){}var d=t==='dark'||(t!=='light'&&typeof matchMedia==='function'&&matchMedia('(prefers-color-scheme:dark)').matches);var el=document.createElement('div');el.id='statamic-admin-bar';el.dataset.endpoint=c.endpoint;el.dataset.cookie=c.cookie;if(c.cookieDomain)el.dataset.cookieDomain=c.cookieDomain;if(c.nonce)el.dataset.nonce=c.nonce;el.dataset.height=h;el.dataset.theme=d?'dark':'light';if(col){el.dataset.collapsed='1';el.style.cssText='position:fixed;bottom:0;right:0;z-index:99999;height:0;width:0;overflow:visible'}else{document.documentElement.style.setProperty('--admin-bar-height',h);el.style.cssText='position:sticky;top:0;z-index:99999;height:'+h+';display:block;background:'+(d?'#09090b':'#ffffff')+';border-bottom:1px solid '+(d?'#27272a':'#e4e4e7')}var mount=function(){if(!document.body){document.addEventListener('DOMContentLoaded',mount,{once:true});return}document.body.prepend(el);if(c.viteClient){var vc=document.createElement('script');vc.type='module';if(c.nonce)vc.nonce=c.nonce;vc.src=c.viteClient;document.head.appendChild(vc)}var s=document.createElement('script');s.type='module';if(c.nonce)s.nonce=c.nonce;s.src=c.src;document.head.appendChild(s)};mount()}catch(e){}})({$json});
JS;

        return sprintf('<script data-statamic-admin-bar="boot"%s>%s</script>', $nonceAttr, $js);
    }

    public function hasRendered(Request $request): bool
    {
        return (bool) $request->attributes->get(self::RENDERED_ATTRIBUTE, false);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function renderExternalScript(string $bootUrl, array $config): string
    {
        $attrs = [
            'data-statamic-admin-bar="boot"',
            'defer',
            sprintf('src="%s"', e($bootUrl)),
            sprintf('data-src="%s"', e((string) $config['src'])),
            sprintf('data-endpoint="%s"', e((string) $config['endpoint'])),
            sprintf('data-cookie="%s"', e((string) $config['cookie'])),
            sprintf('data-require-cookie="%s"', $config['requireCookie'] ? '1' : '0'),
            sprintf('data-height="%s"', e((string) $config['height'])),
        ];

        if (is_string($config['viteClient'] ?? null)) {
            $attrs[] = sprintf('data-vite-client="%s"', e($config['viteClient']));
        }

        if (is_string($config['cookieDomain'] ?? null)) {
            $attrs[] = sprintf('data-cookie-domain="%s"', e($config['cookieDomain']));
        }

        if (is_string($config['nonce'] ?? null)) {
            $attrs[] = sprintf('nonce="%s"', e($config['nonce']));
            $attrs[] = sprintf('data-nonce="%s"', e($config['nonce']));
        }

        return '<script '.implode(' ', $attrs).'></script>';
    }

    private function shouldUseExternalBootScript(): bool
    {
        return config('statamic.admin-bar.boot_script', 'inline') === 'external';
    }

    private function entryAssetUrl(string $entryKey, ?string $hotUrl): ?string
    {
        if ($hotUrl !== null) {
            return $hotUrl.'/'.$entryKey;
        }

        $manifestPath = $this->manifestPath();

        if (! is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        if (! is_array($manifest)) {
            return null;
        }

        $entry = $manifest[$entryKey] ?? null;

        if (! is_array($entry) || ! is_string($entry['file'] ?? null)) {
            return null;
        }

        return '/vendor/statamic-admin-bar/build/'.ltrim($entry['file'], '/');
    }

    private function hotUrl(): ?string
    {
        $hotFile = __DIR__.'/../resources/dist/hot';

        if (! is_file($hotFile)) {
            return null;
        }

        $hotUrl = trim((string) file_get_contents($hotFile));

        return $hotUrl !== '' ? rtrim($hotUrl, '/') : null;
    }

    private function manifestPath(): string
    {
        $published = public_path('vendor/statamic-admin-bar/build/manifest.json');

        if (is_file($published)) {
            return $published;
        }

        return __DIR__.'/../resources/dist/build/manifest.json';
    }

    private function cspNonce(): ?string
    {
        $nonce = Vite::cspNonce();

        return is_string($nonce) && $nonce !== '' ? $nonce : null;
    }
}
