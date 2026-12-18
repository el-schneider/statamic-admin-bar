<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Middleware;

use Closure;
use ElSchneider\StatamicAdminBar\Renderer;
use Illuminate\Http\Request;
use Statamic\Statamic;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InjectAdminBar
{
    public function __construct(private readonly Renderer $renderer) {}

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

        $updated = preg_replace_callback(
            '/<body\b[^>]*>/i',
            static fn (array $matches): string => $matches[0].$snippet,
            $content,
            1,
        );

        if (is_string($updated) && $updated !== $content) {
            $response->setContent($updated);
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

        if (Statamic::isCpRoute() || str_starts_with(ltrim($request->path(), '/'), '!/')) {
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
}
