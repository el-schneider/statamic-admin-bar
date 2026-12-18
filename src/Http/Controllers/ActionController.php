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

final class ActionController extends Controller
{
    public function __construct(
        private readonly Access $access,
        private readonly AdminBarManager $manager,
        private readonly UrlResolver $urlResolver,
    ) {}

    public function __invoke(Request $request, string $id): JsonResponse
    {
        $user = $this->access->resolveUser();

        if ($user === null) {
            return response()->json(['error' => 'Unauthorized'], 403);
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

        $bar = $this->manager->buildBar($context);
        $action = $bar->findAction($id);

        if ($action === null || ! $action->hasHandler() || $bar->isRemoved($id)) {
            return response()->json(['error' => 'Action not found'], 404);
        }

        if (! $action->isVisible($context)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $result = $action->execute($context);

        return response()->json($result);
    }
}
