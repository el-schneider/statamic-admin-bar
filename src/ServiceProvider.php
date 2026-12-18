<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar;

use ElSchneider\StatamicAdminBar\Http\Middleware\InjectAdminBar;
use ElSchneider\StatamicAdminBar\Http\Middleware\SyncAdminBarCookie;
use ElSchneider\StatamicAdminBar\Listeners\LoginListener;
use ElSchneider\StatamicAdminBar\Listeners\LogoutListener;
use ElSchneider\StatamicAdminBar\Menu\BuiltInItems;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Blade;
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

    /** @var array<string, string> */
    protected $routes = [
        'actions' => __DIR__.'/../routes/actions.php',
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
        $this->app->singleton(AdminBarManager::class, static fn ($app): AdminBarManager => new AdminBarManager(
            $app->make(BuiltInItems::class),
        ));
    }

    public function bootAddon(): void
    {
        $this->publishes([
            __DIR__.'/../config/statamic/admin-bar.php' => config_path('statamic/admin-bar.php'),
        ], 'statamic-admin-bar-config');

        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'admin-bar');

        $cookieName = $this->app->make(Access::class)->cookieName();
        EncryptCookies::except($cookieName);

        Blade::directive('adminBar', static fn (): string => '<?php echo app(\\ElSchneider\\StatamicAdminBar\\Renderer::class)->render(); ?>');

        $this->registerPermissions();
        $this->registerPreferences();
    }

    private function registerPermissions(): void
    {
        Permission::extend(static function (): void {
            Permission::group('admin_bar', __('Admin Bar'), static function (): void {
                Permission::register('view admin bar')
                    ->label(__('View Admin Bar'));
            });
        });
    }

    private function registerPreferences(): void
    {
        /** @var Preferences $preferences */
        $preferences = Preference::getFacadeRoot();

        $preferences->extend(static function (Preferences $preferences): void {
            $preferences->tab('admin_bar', __('Admin Bar'), static function (Preferences $tab): void {
                $tab->register('admin_bar_enabled', [
                    'type' => 'toggle',
                    'display' => __('admin-bar::strings.enabled'),
                    'width' => 25,
                    'default' => true,
                ]);

                $tab->register('admin_bar_mode', [
                    'type' => 'select',
                    'display' => __('admin-bar::strings.mode'),
                    'instructions' => __('admin-bar::strings.mode_instructions'),
                    'width' => 25,
                    'default' => 'default',
                    'options' => [
                        'default' => __('admin-bar::strings.mode_default'),
                        'minimal' => __('admin-bar::strings.mode_minimal'),
                        'full' => __('admin-bar::strings.mode_full'),
                    ],
                ]);

                $tab->register('admin_bar_theme', [
                    'type' => 'select',
                    'display' => __('admin-bar::strings.theme'),
                    'instructions' => __('admin-bar::strings.theme_instructions'),
                    'width' => 25,
                    'default' => 'system',
                    'options' => [
                        'system' => __('admin-bar::strings.theme_system'),
                        'light' => __('Light'),
                        'dark' => __('Dark'),
                    ],
                ]);

                $tab->register('admin_bar_site_label', [
                    'type' => 'button_group',
                    'display' => __('admin-bar::strings.short_site_label'),
                    'instructions' => __('admin-bar::strings.short_site_label_instructions'),
                    'width' => 25,
                    'default' => 'locale',
                    'options' => [
                        'locale' => __('Locale'),
                        'name' => __('Name'),
                    ],
                ]);

                $tab->register('admin_bar_custom_links', [
                    'type' => 'grid',
                    'display' => __('admin-bar::strings.custom_links'),
                    'instructions' => __('admin-bar::strings.custom_links_instructions'),
                    'add_row' => __('admin-bar::strings.add_link'),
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
                                'validate' => 'required',
                            ],
                        ],
                        [
                            'handle' => 'new_tab',
                            'field' => [
                                'type' => 'toggle',
                                'display' => __('admin-bar::strings.open_in_new_tab'),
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
