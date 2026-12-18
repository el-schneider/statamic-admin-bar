<?php

declare(strict_types=1);

use Statamic\Auth\User as UserModel;
use Statamic\Entries\Entry as EntryModel;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Role;
use Statamic\Facades\User;
use Tests\TestCase;

uses(TestCase::class)->in('Feature');

function superUser(string $email = 'admin@example.com'): UserModel
{
    $user = User::make()->email($email)->data(['name' => 'Admin User'])->makeSuper();
    $user->save();

    return $user;
}

/**
 * @param  list<string>  $permissions
 */
function userWithPermissions(array $permissions, string $email = 'editor@example.com', string $roleHandle = 'editor'): UserModel
{
    Role::make($roleHandle)->title(ucfirst($roleHandle))->permissions($permissions)->save();

    $user = User::make()->email($email)->data(['name' => 'Test Editor'])->assignRole($roleHandle);
    $user->save();

    return $user;
}

/**
 * @param  array<string, mixed>  $data
 */
function makePage(string $slug = 'home', array $data = [], bool $published = true, string $site = 'default'): EntryModel
{
    if (! Collection::findByHandle('pages')) {
        Collection::make('pages')
            ->title('Pages')
            ->routes('/{slug}')
            ->template('layout')
            ->save();
    }

    $entry = Entry::make()
        ->id("{$slug}-{$site}-id")
        ->collection('pages')
        ->locale($site)
        ->slug($slug)
        ->published($published)
        ->data(array_merge(['title' => ucfirst($slug)], $data));

    $entry->save();

    return $entry;
}
