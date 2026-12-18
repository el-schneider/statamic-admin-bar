<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Access;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Statamic\StaticCaching\Cacher;

it('injects nothing for anonymous visitors when static caching is disabled', function (): void {
    config()->set('statamic.static_caching.strategy', null);
    makePage('home');

    $response = $this->get('/home')->assertOk();

    expect($response->getContent())->not->toContain('data-statamic-admin-bar="boot"');
});

it('auto-injects once for authorized editors on uncached pages', function (): void {
    config()->set('statamic.static_caching.strategy', null);
    makePage('welcome');

    $response = $this->actingAs(superUser())->get('/welcome')->assertOk();
    $html = (string) $response->getContent();

    expect(substr_count($html, 'data-statamic-admin-bar="boot"'))->toBe(1)
        ->and($html)->toContain('"requireCookie":false');
});

it('emits identical cookie-gated boot script for everyone when static caching is enabled', function (): void {
    config()->set('statamic.static_caching.strategy', 'half');
    makePage('cached-page');

    $anonHtml = (string) $this->get('/cached-page')->assertOk()->getContent();
    $adminHtml = (string) $this->actingAs(superUser())->get('/cached-page')->assertOk()->getContent();

    expect($anonHtml)->toContain('data-statamic-admin-bar="boot"')
        ->and($anonHtml)->toContain('"requireCookie":true')
        ->and($anonHtml)->toBe($adminHtml);
});

it('skips auto-injection on Live Preview responses and avoids double injection with manual tags', function (): void {
    config()->set('statamic.static_caching.strategy', null);

    $admin = superUser();

    expect((string) $this->actingAs($admin)->get('/preview-sim')->assertOk()->getContent())
        ->not->toContain('data-statamic-admin-bar="boot"');

    $manualHtml = (string) $this->actingAs($admin)->get('/manual-blade')->assertOk()->getContent();
    expect(substr_count($manualHtml, 'data-statamic-admin-bar="boot"'))->toBe(1);
});

it('queues hint cookie on authorized login and forgets it on logout', function (): void {
    $cookieName = app(Access::class)->cookieName();
    $admin = superUser();

    Event::dispatch(new Login('web', $admin, false));

    $queued = Cookie::getQueuedCookies();
    $hint = collect($queued)->first(fn ($c) => $c->getName() === $cookieName);

    expect($hint)->not->toBeNull()
        ->and($hint->getValue())->toBe('1')
        ->and($hint->isHttpOnly())->toBeFalse();

    Event::dispatch(new Logout('web', $admin));

    $forgotten = collect(Cookie::getQueuedCookies())->last(fn ($c) => $c->getName() === $cookieName);
    expect($forgotten)->not->toBeNull()
        ->and($forgotten->getExpiresTime())->toBeLessThan(time());
});

it('invalidates a single URL via Statamic v6 Cacher::invalidateUrls without raw HTML in toast', function (): void {
    config()->set('statamic.static_caching.strategy', 'full');

    $mockCacher = Mockery::mock(Cacher::class);
    $mockCacher->shouldReceive('invalidateUrls')
        ->once()
        ->with(['http://localhost/about?page=2']);
    $this->app->instance(Cacher::class, $mockCacher);

    $response = $this->actingAs(superUser())
        ->postJson('/!/statamic-admin-bar/cache/static', ['url' => 'http://localhost/about?page=2'])
        ->assertOk();

    expect($response->json('message'))
        ->toContain('/about')
        ->not->toContain('<code>');
});
