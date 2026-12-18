<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Facades\AdminBar;
use ElSchneider\StatamicAdminBar\Menu\Bar;
use ElSchneider\StatamicAdminBar\Menu\Context;
use ElSchneider\StatamicAdminBar\Menu\Group;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Preference;
use Statamic\Facades\Site;
use Statamic\Facades\Stache;

it('defaults to minimal mode without content navigation dropdowns', function (): void {
    makePage('minimal-test');

    $response = $this->actingAs(superUser())
        ->getJson('/!/statamic-admin-bar?url=http://localhost/minimal-test')
        ->assertOk();

    $startIds = collect($response->json('items.start'))->pluck('id')->all();
    $endIds = collect($response->json('items.end'))->pluck('id')->all();

    expect($response->json('mode'))->toBe('minimal')
        ->and($startIds)->toBe(['home'])
        ->and($endIds)->toContain('environment')
        ->and($response->json('entry.type'))->toBe('entry')
        ->and($response->json('entry.new_tab'))->toBeTrue()
        ->and($response->json('entry.localizations.0.edit_url'))->not->toBeEmpty()
        ->and($response->json('cache'))->not->toBeNull()
        ->and($response->json('user.email'))->toBe('admin@example.com');
});

it('includes collections in full mode', function (): void {
    config()->set('statamic.admin-bar.mode', 'full');
    makePage('full-test');

    $response = $this->actingAs(superUser())
        ->getJson('/!/statamic-admin-bar?url=http://localhost/full-test')
        ->assertOk();

    $startIds = collect($response->json('items.start'))->pluck('id')->all();

    expect($response->json('mode'))->toBe('full')
        ->and($startIds)->toContain('home', 'collections');
});

it('supports AdminBar::extend links, groups, badges, ordering, removals, only(), and inline actions', function (): void {
    makePage('extensible');
    $executedForPath = null;

    AdminBar::extend(function (Bar $bar, Context $context) use (&$executedForPath): void {
        $bar->link('first-after', 'First')
            ->url('https://first.example'.$context->path)
            ->after('home');

        $bar->link('second-after', 'Second')
            ->url('https://second.example'.$context->path)
            ->after('home');

        $bar->group('tools', 'Tools', function (Group $group) use (&$executedForPath): void {
            $group->link('docs', 'Docs')->url('https://docs.example');
            $group->divider();
            $group->action('purge-cdn', 'Purge CDN')
                ->handle(function (Context $ctx) use (&$executedForPath): string {
                    $executedForPath = $ctx->path;

                    return "Purged {$ctx->path}";
                })
                ->reload();
        });

        // Cross-section anchor without explicit ->section('end')
        $bar->badge('release', 'v1')->variant('outline')->before('environment');
        $bar->only(['home', 'first-after', 'second-after', 'tools', 'release', 'environment']);
    });

    $admin = superUser();

    $response = $this->actingAs($admin)
        ->getJson('/!/statamic-admin-bar?url=http://localhost/extensible')
        ->assertOk();

    $startIds = collect($response->json('items.start'))->pluck('id')->all();
    $endIds = collect($response->json('items.end'))->pluck('id')->all();

    expect($startIds)->toBe(['home', 'first-after', 'second-after', 'tools'])
        ->and($endIds)->toBe(['release', 'environment'])
        ->and($response->json('items.start.1.url'))->toBe('https://first.example/extensible');

    // Nested action inside a kept group still executes under Bar::only()
    $this->actingAs($admin)
        ->postJson('/!/statamic-admin-bar/actions/purge-cdn', ['url' => 'http://localhost/extensible'])
        ->assertOk()
        ->assertJson([
            'message' => 'Purged /extensible',
            'reload' => true,
        ]);

    expect($executedForPath)->toBe('/extensible');
});

it('respects permission gates on inline actions', function (): void {
    AdminBar::extend(function (Bar $bar): void {
        $bar->action('restricted-job', 'Restricted')
            ->handle(fn (): string => 'done')
            ->can('access cache utility');
    });

    $viewer = userWithPermissions(['access cp', 'view admin bar'], 'nogate@example.com', 'nogate');

    $this->actingAs($viewer)
        ->postJson('/!/statamic-admin-bar/actions/restricted-job', ['url' => 'http://localhost/'])
        ->assertForbidden();
});

it('renders safe custom links from user preferences and ignores javascript or backslash URLs', function (): void {
    $admin = superUser();
    $admin->setPreference('admin_bar_custom_links', [
        ['label' => 'Status', 'url' => 'https://status.example.com', 'new_tab' => true],
        ['label' => 'XSS', 'url' => 'javascript:alert(1)', 'new_tab' => false],
        ['label' => 'ProtoRel', 'url' => '/\\evil.example', 'new_tab' => false],
    ])->save();

    $response = $this->actingAs($admin)
        ->getJson('/!/statamic-admin-bar?url=http://localhost/')
        ->assertOk();

    $labels = collect($response->json('items.start'))->pluck('label')->all();

    expect($labels)->toContain('Status')
        ->not->toContain('XSS')
        ->not->toContain('ProtoRel');
});

it('resolves multi-site and percent-encoded UTF-8 slugs accurately via explicit url query parameter', function (): void {
    config()->set('statamic.system.multisite', true);
    Site::setSites([
        'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => '/'],
        'de' => ['name' => 'Deutsch', 'locale' => 'de_DE', 'url' => '/de'],
    ]);
    Stache::sites(['en', 'de']);

    $collection = Collection::make('pages')
        ->title('Pages')
        ->sites(['en', 'de'])
        ->routes(['en' => '/{slug}', 'de' => '/{slug}'])
        ->template('layout');
    $collection->save();

    $en = Entry::make()->id('en-about')->collection('pages')->locale('en')->slug('about')->data(['title' => 'About']);
    $en->save();

    $de = Entry::make()->id('de-about')->collection('pages')->locale('de')->origin('en-about')->slug('ueber-uns')->data(['title' => 'Über uns']);
    $de->save();

    $response = $this->actingAs(superUser())
        ->getJson('/!/statamic-admin-bar?url='.urlencode('http://localhost/de/ueber%2Duns'))
        ->assertOk();

    expect($response->json('site.handle'))->toBe('de')
        ->and($response->json('entry.show_site_switcher'))->toBeTrue()
        ->and($response->json('entry.localizations'))->toHaveCount(2);

    $current = collect($response->json('entry.localizations'))->firstWhere('is_current', true);
    expect($current['site_handle'])->toBe('de');
});

it('unwraps structured Page objects into their underlying Entry', function (): void {
    $collection = Collection::make('pages')
        ->title('Pages')
        ->routes('/{slug}')
        ->structureContents(['root' => true])
        ->template('layout');
    $collection->save();

    $home = Entry::make()
        ->id('home-page')
        ->collection('pages')
        ->slug('home')
        ->data(['title' => 'Home']);
    $home->save();

    $collection->structure()->in('default')->tree([['entry' => 'home-page']])->save();

    $response = $this->actingAs(superUser())
        ->getJson('/!/statamic-admin-bar?url=http://localhost/')
        ->assertOk();

    expect($response->json('entry.type'))->toBe('entry')
        ->and($response->json('entry.localizations.0.edit_url'))->not->toBeEmpty();
});

it('registers a dedicated Admin Bar tab in Statamic preferences without renaming General', function (): void {
    Preference::boot();
    $tabs = Preference::tabs();

    expect($tabs->has('general'))->toBeTrue()
        ->and($tabs->get('general')['display'])->toBe('General')
        ->and($tabs->has('admin_bar'))->toBeTrue()
        ->and($tabs->get('admin_bar')['display'])->toBe('Admin Bar')
        ->and(array_keys($tabs->get('admin_bar')['fields']))->toContain(
            'admin_bar_enabled',
            'admin_bar_mode',
            'admin_bar_theme',
            'admin_bar_site_label',
            'admin_bar_custom_links',
        );
});

it('serializes typed variant across links, actions, groups, and user logout without leaking class', function (): void {
    AdminBar::extend(function (Bar $bar): void {
        $bar->link('danger-link', 'Danger Link')
            ->url('/danger')
            ->variant('destructive');

        $bar->action('danger-action', 'Danger Action')
            ->handle(fn (): string => 'ok')
            ->variant('destructive');

        $bar->group('danger-group', 'Danger Group', function (Group $group): void {
            $group->link('child', 'Child')->url('/child');
        })->variant('destructive');
    });

    $response = $this->actingAs(superUser())
        ->getJson('/!/statamic-admin-bar?url=http://localhost/')
        ->assertOk();

    $start = collect($response->json('items.start'))->keyBy('id');
    $logout = collect($response->json('user.items'))->firstWhere('id', 'user.logout');

    expect($start->get('danger-link')['variant'])->toBe('destructive')
        ->and($start->get('danger-link'))->not->toHaveKey('class')
        ->and($start->get('danger-action')['variant'])->toBe('destructive')
        ->and($start->get('danger-action'))->not->toHaveKey('class')
        ->and($start->get('danger-group')['variant'])->toBe('destructive')
        ->and($start->get('danger-group'))->not->toHaveKey('class')
        ->and($logout['variant'])->toBe('destructive')
        ->and($logout)->not->toHaveKey('class');
});
