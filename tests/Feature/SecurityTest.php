<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Facades\AdminBar;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use Illuminate\Support\Facades\Route;

it('blocks unauthenticated and unauthorized users from all addon endpoints', function (): void {
    $entry = makePage('secret');

    AdminBar::extend(function (Bar $bar): void {
        $bar->action('secret-action', 'Secret')->handle(fn (): string => 'ran');
    });

    // Unauthenticated
    $this->getJson('/!/statamic-admin-bar')->assertForbidden();
    $this->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])->assertForbidden();
    $this->getJson('/!/statamic-admin-bar/cache/stats')->assertForbidden();
    $this->postJson('/!/statamic-admin-bar/cache/stache')->assertForbidden();
    $this->postJson('/!/statamic-admin-bar/actions/secret-action')->assertForbidden();

    // Authenticated user without CP or admin bar permissions
    $member = userWithPermissions([], 'member@example.com', 'member');
    $this->actingAs($member)->getJson('/!/statamic-admin-bar')->assertForbidden();
    $this->actingAs($member)->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])->assertForbidden();
    $this->actingAs($member)->getJson('/!/statamic-admin-bar/cache/stats')->assertForbidden();
    $this->actingAs($member)->postJson('/!/statamic-admin-bar/cache/stache')->assertForbidden();
    $this->actingAs($member)->postJson('/!/statamic-admin-bar/actions/secret-action')->assertForbidden();
});

it('enforces granular entry publish and cache management permissions', function (): void {
    $entry = makePage('about');
    $viewer = userWithPermissions(['access cp', 'view admin bar'], 'viewer@example.com', 'viewer');

    $this->actingAs($viewer)
        ->getJson('/!/statamic-admin-bar?url=http://localhost/about')
        ->assertOk();

    // Viewer cannot publish entries or manage caches
    $this->actingAs($viewer)
        ->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->getJson('/!/statamic-admin-bar/cache/stats')
        ->assertForbidden();

    $this->actingAs($viewer)
        ->postJson('/!/statamic-admin-bar/cache/stache')
        ->assertForbidden();

    // Entry remains published
    expect($entry->fresh()->published())->toBeTrue();
});

it('allows authorized editors to explicitly set entry publish state', function (): void {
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

    // Sending false again stays false (not a blind toggle)
    $this->actingAs($editor)
        ->putJson("/!/statamic-admin-bar/entry/{$entry->id()}", ['published' => false])
        ->assertOk()
        ->assertJsonPath('data.published', false);

    expect($entry->fresh()->published())->toBeFalse();
});

it('does not hijack the host /test route', function (): void {
    expect(Route::getRoutes()->getByName('test'))->toBeNull();
    $this->get('/test')->assertNotFound();
});

it('scopes locale switching to addon routes without mutating frontend web locale', function (): void {
    $user = superUser('german@example.com');
    $user->setPreference('locale', 'de')->save();

    app()->setLocale('en');
    makePage('locale-check');

    $this->actingAs($user)->get('/locale-check')->assertOk();
    expect(app()->getLocale())->toBe('en');

    $this->actingAs($user)->getJson('/!/statamic-admin-bar?url=http://localhost/locale-check')->assertOk();
    expect(app()->getLocale())->toBe('de');
});

it('rejects untrusted foreign URLs for per-route static cache clearing', function (): void {
    config()->set('statamic.static_caching.strategy', 'half');

    $this->actingAs(superUser())
        ->postJson('/!/statamic-admin-bar/cache/static', ['url' => 'https://evil.example/steal'])
        ->assertUnprocessable();
});
