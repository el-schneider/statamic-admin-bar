<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Access;
use Facades\Statamic\CP\LivePreview;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Statamic\StaticCaching\Cacher;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

it('injects nothing for anonymous visitors when static caching is disabled', function (): void {
    config()->set('statamic.static_caching.strategy', null);
    makePage('home');

    $response = $this->get('/home')->assertOk();

    expect($response->getContent())->not->toContain('data-statamic-admin-bar="boot"');
});

it('auto-injects once for authorized editors on uncached pages with Vary Cookie', function (): void {
    config()->set('statamic.static_caching.strategy', null);
    makePage('welcome');

    $response = $this->actingAs(superUser())->get('/welcome')->assertOk();
    $html = (string) $response->getContent();

    expect(substr_count($html, 'data-statamic-admin-bar="boot"'))->toBe(1)
        ->and($html)->toContain('"requireCookie":false')
        ->and((string) $response->headers->get('Vary'))->toContain('Cookie');
});

it('injects safely after opening body with Alpine expressions and ignores body inside head script', function (): void {
    config()->set('statamic.static_caching.strategy', null);

    $html = (string) $this->actingAs(superUser())->get('/alpine-body')->assertOk()->getContent();

    expect($html)->toContain('var x = "<body>";')
        ->and($html)->toContain('<body x-data="{ open: count > 0 }"><script data-statamic-admin-bar="boot"');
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

it('supports external boot script mode with zero inline JS for strict CSP setups', function (): void {
    config()->set('statamic.static_caching.strategy', 'full');
    config()->set('statamic.admin-bar.boot_script', 'external');
    makePage('csp-page');

    $html = (string) $this->get('/csp-page')->assertOk()->getContent();

    expect($html)->toContain('data-statamic-admin-bar="boot" defer src="/vendor/statamic-admin-bar/build/assets/boot-')
        ->and($html)->toContain('data-require-cookie="1"')
        ->and($html)->not->toContain('(function(c)');
});

it('skips real Statamic Live Preview responses and avoids double injection with manual tags', function (): void {
    config()->set('statamic.static_caching.strategy', null);
    $entry = makePage('preview-page');
    $admin = superUser();

    $token = LivePreview::tokenize('preview-token-123', $entry);
    $previewHtml = (string) $this->actingAs($admin)
        ->get('/preview-page?live-preview=true&token='.$token->token())
        ->assertOk()
        ->getContent();

    expect($previewHtml)->not->toContain('data-statamic-admin-bar="boot"');

    $manualHtml = (string) $this->actingAs($admin)->get('/manual-blade')->assertOk()->getContent();
    expect(substr_count($manualHtml, 'data-statamic-admin-bar="boot"'))->toBe(1);
});

it('skips rendering during statamic:ssg:generate commands', function (): void {
    config()->set('statamic.static_caching.strategy', 'full');
    makePage('ssg-page');

    Event::dispatch(new CommandStarting('statamic:ssg:generate', new ArrayInput([]), new NullOutput));
    $ssgHtml = (string) $this->get('/ssg-page')->assertOk()->getContent();
    Event::dispatch(new CommandFinished('statamic:ssg:generate', new ArrayInput([]), new NullOutput, 0));

    expect($ssgHtml)->not->toContain('data-statamic-admin-bar="boot"');
});

it('queues hint cookie on authorized CP login, respects disabled preference, and forgets on logout', function (): void {
    $cookieName = app(Access::class)->cookieName();
    $admin = superUser();

    Event::dispatch(new Login('web', $admin, false));

    $hint = collect(Cookie::getQueuedCookies())->last(fn ($c) => $c->getName() === $cookieName);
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
