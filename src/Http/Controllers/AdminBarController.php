<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Controllers;

use ElSchneider\StatamicAdminBar\Access;
use ElSchneider\StatamicAdminBar\AdminBarManager;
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

        if ($user === null) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (! $this->access->hasHintCookie($request)) {
            $this->access->queueHintCookie();
        }

        $context = $this->urlResolver->resolveContext($request, $user);

        return response()
            ->json($this->manager->payload($context))
            ->header('Cache-Control', 'private, no-store');
    }
}
