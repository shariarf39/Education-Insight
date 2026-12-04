<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Support\Permissions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait SeedsRoles
{
    protected function seedRoles(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (Permissions::roleMatrix() as $role => $perms) {
            Role::findOrCreate($role, 'web')->syncPermissions($perms);
        }
    }

    protected function staff(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(['type' => 'staff', 'is_reporter' => in_array($role, ['Reporter', 'Contributor'], true)] + $attributes);
        $user->assignRole($role);

        return $user;
    }
}
