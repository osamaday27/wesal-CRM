<?php

namespace Tests;

use App\Providers\AuthServiceProvider;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesCrmData;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase, CreatesCrmData;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Creates a verified user holding exactly the given permissions. */
    protected function userWith(array $permissions = [], array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        if ($permissions) {
            $user->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    protected function owner(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate(AuthServiceProvider::SUPER_ADMIN_ROLE, 'web'));

        return $user->fresh();
    }
}
