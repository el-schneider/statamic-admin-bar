<?php

declare(strict_types=1);

namespace Tests;

use ElSchneider\StatamicAdminBar\Facades\AdminBar;
use ElSchneider\StatamicAdminBar\Renderer;
use ElSchneider\StatamicAdminBar\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    protected function setUp(): void
    {
        parent::setUp();

        // AddonTestCase wipes the fake Stache directory only in tearDown; a killed run leaves it behind.
        $this->deleteFakeStacheDirectory();
        AdminBar::clearExtensions();
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('statamic.editions.pro', true);
        $app['config']->set('statamic.users.repositories.file.paths.roles', __DIR__.'/__fixtures__/dev-null/roles.yaml');
        $app['config']->set('statamic.users.repositories.file.paths.groups', __DIR__.'/__fixtures__/dev-null/groups.yaml');
        $app['config']->set('view.paths', [__DIR__.'/__fixtures__/views']);

        $app->booting(function (): void {
            Route::middleware(['web', 'statamic.web'])->group(function (): void {
                Route::get('/manual-blade', fn () => response(
                    '<html><body>'.app(Renderer::class)->render().'<p>Manual</p></body></html>',
                    200,
                    ['Content-Type' => 'text/html'],
                ));

                Route::get('/alpine-body', fn () => response(
                    '<html><head><script>var x = "<body>";</script></head><body x-data="{ open: count > 0 }"><p>Alpine</p></body></html>',
                    200,
                    ['Content-Type' => 'text/html'],
                ));
            });
        });
    }
}
