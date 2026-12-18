<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Middleware;

use Closure;
use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\Renderer;
use Illuminate\Http\Request;
use Statamic\Statamic;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InjectAdminBar
{
    public function __construct(
        private readonly Access $access,
        private readonly Renderer $renderer,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldInject($request, $response)) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || $content === '' || str_contains($content, 'data-statamic-admin-bar="boot"')) {
            return $response;
        }

        $snippet = $this->renderer->render($request);

        if ($snippet === '') {
            return $response;
        }

        $updated = $this->injectAfterOpeningBody($content, $snippet);

        if ($updated === null) {
            return $response;
        }

        $response->setContent($updated);
        $response->headers->remove('Content-Length');

        // Personalized injection on uncached sites must not be cached by an upstream CDN/proxy.
        if (! $this->access->isStaticCachingEnabled()) {
            $vary = array_filter(array_map('trim', explode(',', (string) $response->headers->get('Vary', ''))));
            if (! in_array('Cookie', $vary, true)) {
                $vary[] = 'Cookie';
                $response->headers->set('Vary', implode(', ', $vary));
            }
            $response->setPrivate();
        }

        return $response;
    }

    private function shouldInject(Request $request, Response $response): bool
    {
        if (! (bool) config('statamic.admin-bar.auto_inject', true)) {
            return false;
        }

        if ($this->renderer->hasRendered($request)) {
            return false;
        }

        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($request->ajax() || $request->expectsJson() || $request->headers->has('X-Inertia')) {
            return false;
        }

        if ($this->access->isLivePreview($request)) {
            return false;
        }

        $actionPrefix = trim((string) config('statamic.routes.action', '!'), '/').'/';
        if (Statamic::isCpRoute() || str_starts_with(ltrim($request->path(), '/'), $actionPrefix)) {
            return false;
        }

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if ($response->isRedirection() || $response->headers->has('X-Statamic-Live-Preview')) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');

        return str_contains(strtolower($contentType), 'text/html');
    }

    /**
     * Find the opening <body> tag after </head> (if present) using a quote-aware pattern
     * so inline scripts or attributes containing `>` (e.g. Alpine expressions) are never corrupted.
     */
    private function injectAfterOpeningBody(string $html, string $snippet): ?string
    {
        $offset = 0;
        $headEnd = stripos($html, '</head>');

        if ($headEnd !== false) {
            $offset = $headEnd + 7;
        }

        if (preg_match('/<body\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i', $html, $matches, PREG_OFFSET_CAPTURE, $offset) !== 1) {
            return null;
        }

        [$tag, $position] = $matches[0];
        $insertAt = $position + strlen($tag);

        return substr($html, 0, $insertAt).$snippet.substr($html, $insertAt);
    }
}
