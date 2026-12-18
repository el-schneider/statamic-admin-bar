<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use ElSchneider\StatamicAdminBar\Http\Middleware\InjectAdminBar;
use ElSchneider\StatamicAdminBar\Http\Middleware\SyncAdminBarCookie;
use ElSchneider\StatamicAdminBar\Listeners\LoginListener;
use ElSchneider\StatamicAdminBar\Listeners\LogoutListener;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Statamic\Facades\Permission;
use Statamic\Facades\Preference;
use Statamic\Preferences\Preferences;
use Statamic\Providers\AddonServiceProvider;

final class ServiceProvider extends AddonServiceProvider
{
    /** @var array<string, string> */
    protected $publishables = [
        __DIR__.'/../resources/dist' => '',
    ];

    /** @var array<class-string, list<class-string>> */
    protected $listen = [
        Login::class => [LoginListener::class],
        Logout::class => [LogoutListener::class],
    ];

    /** @var array<string, list<class-string>> */
    protected $middlewareGroups = [
        'statamic.web' => [
            InjectAdminBar::class,
        ],
        'statamic.cp.authenticated' => [
            SyncAdminBarCookie::class,
        ],
    ];

    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(__DIR__.'/../config/statamic/admin-bar.php', 'statamic.admin-bar');

        $this->app->singleton(Access::class);
        $this->app->singleton(AdminBarManager::class);
    }

    public function bootAddon(): void
    {
        $this->publishes([
            __DIR__.'/../config/statamic/admin-bar.php' => config_path('statamic/admin-bar.php'),
        ], 'statamic-admin-bar-config');

        $access = $this->app->make(Access::class);
        EncryptCookies::except($access->cookieName());

        $this->trackSsgCommands($access);

        Blade::directive('adminBar', static fn (): string => '<?php echo app(\ElSchneider\StatamicAdminBar\Renderer::class)->render(); ?>');

        $this->registerPermissions();
        $this->registerPreferences();
    }

    private function trackSsgCommands(Access $access): void
    {
        $ssgCommands = ['ssg:generate', 'statamic:ssg:generate'];

        Event::listen(CommandStarting::class, static function (CommandStarting $event) use ($access, $ssgCommands): void {
            if (in_array($event->command, $ssgCommands, true)) {
                $access->markSsgRunning(true);
            }
        });

        Event::listen(CommandFinished::class, static function (CommandFinished $event) use ($access, $ssgCommands): void {
            if (in_array($event->command, $ssgCommands, true)) {
                $access->markSsgRunning(false);
            }
        });
    }

    private function registerPermissions(): void
    {
        Permission::extend(static function (): void {
            Permission::group('admin_bar', __('statamic-admin-bar::strings.admin_bar'), static function (): void {
                Permission::register('view admin bar')
                    ->label(__('statamic-admin-bar::strings.view_admin_bar'));
            });
        });
    }

    private function registerPreferences(): void
    {
        /** @var Preferences $preferences */
        $preferences = Preference::getFacadeRoot();

        $preferences->extend(static function (Preferences $preferences): void {
            $preferences->tab('admin_bar', __('statamic-admin-bar::strings.admin_bar'), static function (Preferences $tab): void {
                $tab->register('admin_bar_enabled', [
                    'type' => 'toggle',
                    'display' => __('statamic-admin-bar::strings.enabled'),
                    'width' => 25,
                    'default' => true,
                ]);

                $tab->register('admin_bar_mode', [
                    'type' => 'select',
                    'display' => __('statamic-admin-bar::strings.mode'),
                    'instructions' => __('statamic-admin-bar::strings.mode_instructions'),
                    'width' => 25,
                    'default' => 'default',
                    'options' => [
                        'default' => __('statamic-admin-bar::strings.mode_default'),
                        'minimal' => __('statamic-admin-bar::strings.mode_minimal'),
                        'full' => __('statamic-admin-bar::strings.mode_full'),
                    ],
                ]);

                $tab->register('admin_bar_theme', [
                    'type' => 'select',
                    'display' => __('statamic-admin-bar::strings.theme'),
                    'instructions' => __('statamic-admin-bar::strings.theme_instructions'),
                    'width' => 25,
                    'default' => 'system',
                    'options' => [
                        'system' => __('statamic-admin-bar::strings.theme_system'),
                        'light' => __('Light'),
                        'dark' => __('Dark'),
                    ],
                ]);

                $tab->register('admin_bar_site_label', [
                    'type' => 'button_group',
                    'display' => __('statamic-admin-bar::strings.short_site_label'),
                    'instructions' => __('statamic-admin-bar::strings.short_site_label_instructions'),
                    'width' => 25,
                    'default' => 'locale',
                    'options' => [
                        'locale' => __('Locale'),
                        'name' => __('Name'),
                    ],
                ]);

                $tab->register('admin_bar_custom_links', [
                    'type' => 'grid',
                    'display' => __('statamic-admin-bar::strings.custom_links'),
                    'instructions' => __('statamic-admin-bar::strings.custom_links_instructions'),
                    'add_row' => __('statamic-admin-bar::strings.add_link'),
                    'fields' => [
                        [
                            'handle' => 'label',
                            'field' => [
                                'type' => 'text',
                                'display' => __('Label'),
                                'validate' => 'required',
                            ],
                        ],
                        [
                            'handle' => 'url',
                            'field' => [
                                'type' => 'text',
                                'display' => __('URL'),
                                'validate' => ['required', 'regex:#^(https?://|/(?![/\\\\]))#i'],
                            ],
                        ],
                        [
                            'handle' => 'new_tab',
                            'field' => [
                                'type' => 'toggle',
                                'display' => __('statamic-admin-bar::strings.open_in_new_tab'),
                                'default' => true,
                                'width' => 25,
                            ],
                        ],
                    ],
                ]);
            });
        });
    }
}
