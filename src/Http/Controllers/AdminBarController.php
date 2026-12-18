<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Controllers;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\AdminBarManager;
use ElSchneider\StatamicAdminBar\Menu\Context;
use ElSchneider\StatamicAdminBar\Support\UrlResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Statamic\Http\Controllers\Controller;

final class AdminBarController extends Controller
{
    public function __construct(
        private readonly Access $access,
        private readonly AdminBarManager $manager,
        private readonly UrlResolver $urlResolver,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $this->access->resolveUser();

        if ($user === null || ! $this->access->canView($user)) {
            return response()->json([
                'login' => $this->access->loginUrl(),
                'labels' => [
                    'session_expired' => __('admin-bar::strings.session_expired'),
                    'login' => __('Log in'),
                    'dismiss' => __('admin-bar::strings.dismiss'),
                ],
            ], 403);
        }

        if (! $this->access->hasHintCookie($request)) {
            $this->access->queueHintCookie();
        }

        $url = $this->urlResolver->resolveUrl($request);
        $site = $this->urlResolver->resolveSite($url);
        $path = $this->urlResolver->resolvePath($url);
        $content = $this->urlResolver->resolveContent($url);

        $context = new Context(
            user: $user,
            site: $site,
            url: $url,
            path: $path,
            content: $content,
            request: $request,
        );

        return response()->json($this->manager->payload($context));
    }
}
