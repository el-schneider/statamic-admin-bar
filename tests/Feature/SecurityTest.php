<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Facades\AdminBar;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use ElSchneider\StatamicAdminBar\Menu\Group;
use Illuminate\Support\Facades\Route;

it('blocks unauthenticated and unauthorized users from all addon endpoints', function (): void {
    $entry = makePage('secret');

    AdminBar::extend(function (Bar $bar): void {
        $bar->action('secret-action', 'Secret')->handle(fn (): string => 'ran');
    });

    // Unauthenticated gets 403 login prompt on data fetch, 403 on mutations
    $this->getJson('/!/statamic-admin-bar')->assertForbidden();
    $this->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])->assertForbidden();
    $this->getJson('/!/statamic-admin-bar/cache/stats')->assertForbidden();
    $this->postJson('/!/statamic-admin-bar/cache/stache')->assertForbidden();
    $this->postJson('/!/statamic-admin-bar/actions/secret-action')->assertForbidden();

    // Authenticated user without CP/admin-bar permissions gets 204 on data fetch (silently hides) and 403 on mutations
    $member = userWithPermissions([], 'member@example.com', 'member');
    $this->actingAs($member)->getJson('/!/statamic-admin-bar')->assertNoContent();
    $this->actingAs($member)->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])->assertForbidden();
    $this->actingAs($member)->getJson('/!/statamic-admin-bar/cache/stats')->assertForbidden();
    $this->actingAs($member)->postJson('/!/statamic-admin-bar/cache/stache')->assertForbidden();
    $this->actingAs($member)->postJson('/!/statamic-admin-bar/actions/secret-action')->assertForbidden();
});

it('enforces granular entry view, publish, and cache utility permissions', function (): void {
    $entry = makePage('about', [], false);
    $viewer = userWithPermissions(['access cp', 'view admin bar'], 'viewer@example.com', 'viewer');

    // Without view permission on pages, draft entry metadata must not leak
    $this->actingAs($viewer)
        ->getJson('/!/statamic-admin-bar?url=http://localhost/about')
        ->assertOk()
        ->assertJsonPath('entry', null);

    $this->actingAs($viewer)
        ->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => true])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->getJson('/!/statamic-admin-bar/cache/stats')
        ->assertForbidden();

    $this->actingAs($viewer)
        ->postJson('/!/statamic-admin-bar/cache/stache')
        ->assertForbidden();

    expect($entry->fresh()->published())->toBeFalse();
});

it('enforces ancestor group can() and when() gates on nested inline actions', function (): void {
    AdminBar::extend(function (Bar $bar): void {
        $bar->group('ops', 'Ops', function (Group $group): void {
            $group->action('nuke', 'Nuke')->handle(fn (): string => 'boom');
        })->can('access cache utility');
    });

    $viewer = userWithPermissions(['access cp', 'view admin bar'], 'viewer2@example.com', 'viewer2');

    $this->actingAs($viewer)
        ->postJson('/!/statamic-admin-bar/actions/nuke', ['url' => 'http://localhost/'])
        ->assertForbidden();

    $this->actingAs(superUser())
        ->postJson('/!/statamic-admin-bar/actions/nuke', ['url' => 'http://localhost/'])
        ->assertOk()
        ->assertJsonPath('message', 'boom');
});

it('allows authorized editors to explicitly publish and unpublish entries', function (): void {
    $entry = makePage('pricing');
    $editor = userWithPermissions(
        ['access cp', 'view admin bar', 'view pages entries', 'edit pages entries', 'publish pages entries'],
        'publisher@example.com',
        'publisher',
    );

    $this->actingAs($editor)
        ->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])
        ->assertOk()
        ->assertJsonPath('data.published', false);

    expect($entry->fresh()->published())->toBeFalse();

    // Missing published field fails validation instead of blind toggle
    $this->actingAs($editor)
        ->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", [])
        ->assertUnprocessable();
});

it('does not hijack the host /test route', function (): void {
    expect(Route::getRoutes()->getByName('test'))->toBeNull();
    $this->get('/test')->assertNotFound();
});

it('scopes locale switching to addon routes and restores locale after the request', function (): void {
    $user = superUser('german@example.com');
    $user->setPreference('locale', 'de')->save();

    app()->setLocale('en');
    makePage('locale-check');

    $this->actingAs($user)->get('/locale-check')->assertOk();
    expect(app()->getLocale())->toBe('en');

    $response = $this->actingAs($user)->getJson('/!/statamic-admin-bar?url=http://localhost/locale-check')->assertOk();
    expect($response->json('labels.switch_site'))->toBe('Website wechseln')
        ->and(app()->getLocale())->toBe('en');
});

it('rejects untrusted, wildcard, userinfo, backslash, and empty URLs on per-route static cache clear', function (mixed $badUrl): void {
    config()->set('statamic.static_caching.strategy', 'half');

    $this->actingAs(superUser())
        ->postJson('/!/statamic-admin-bar/cache/static', ['url' => $badUrl])
        ->assertUnprocessable();
})->with([
    'foreign host' => ['https://evil.example/steal'],
    'wildcard flush' => ['http://localhost/*'],
    'backslash parser diff' => ['https://evil.example\\@localhost/foo'],
    'userinfo' => ['http://user@localhost/about'],
    'empty string' => [''],
    'null value' => [null],
]);
