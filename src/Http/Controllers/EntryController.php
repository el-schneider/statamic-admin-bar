<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Http\Controllers;

use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Statamic\Entries\Entry as EntryModel;
use Statamic\Facades\Entry;
use Statamic\Http\Controllers\Controller;

final class EntryController extends Controller
{
    public function __construct(private readonly Access $access) {}

    public function update(Request $request, string $id): JsonResponse
    {
        $user = $this->access->resolveUser();

        if ($user === null) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $entry = Entry::find($id);

        if (! $entry instanceof EntryModel) {
            return response()->json(['error' => 'Entry not found'], 404);
        }

        if (! $user->can('edit', $entry) || ! $user->can('publish', $entry)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'published' => ['required', 'boolean'],
        ]);

        $published = (bool) $validated['published'];

        $result = $published
            ? $entry->publish(['user' => $user])
            : $entry->unpublish(['user' => $user]);

        if ($result === false) {
            return response()->json(['error' => __('statamic-admin-bar::strings.entry_update_failed')], 422);
        }

        $updated = $entry->fresh() ?? $entry;
        $status = (string) $updated->status();

        return response()->json([
            'message' => $published
                ? __('statamic-admin-bar::strings.entry_published')
                : __('statamic-admin-bar::strings.entry_unpublished'),
            'data' => [
                'id' => $updated->id(),
                'published' => $updated->published(),
                'status' => $status,
                'localized_status' => __(ucfirst($status)),
            ],
        ]);
    }
}
