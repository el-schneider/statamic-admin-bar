<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Controllers;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\AdminBarManager;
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

        $context = $this->urlResolver->resolveContext($request, $user);
        $bar = $this->manager->buildBar($context);
        $resolved = $bar->resolveAction($id, $context);

        if ($resolved['status'] === 'forbidden') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($resolved['status'] === 'not_found' || $resolved['action'] === null) {
            return response()->json(['error' => 'Action not found'], 404);
        }

        return response()->json($resolved['action']->execute($context));
    }
}
