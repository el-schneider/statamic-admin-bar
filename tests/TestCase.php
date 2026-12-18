<?php

declare(strict_types=1);

namespace Tests;

use ElSchneider\StatamicAdminBar\Facades\AdminBar;
use ElSchneider\StatamicAdminBar\ServiceProvider;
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
            \Illuminate\Support\Facades\Route::middleware(['web', 'statamic.web'])->group(function (): void {
                \Illuminate\Support\Facades\Route::get('/preview-sim', fn () => response('<html><body><p>Preview</p></body></html>', 200, [
                    'Content-Type' => 'text/html',
                    'X-Statamic-Live-Preview' => '1',
                ]));

                \Illuminate\Support\Facades\Route::get('/manual-blade', fn () => response(
                    '<html><body>'.app(\ElSchneider\StatamicAdminBar\Renderer::class)->render().'<p>Manual</p></body></html>',
                    200,
                    ['Content-Type' => 'text/html'],
                ));
            });
        });
    }
}
