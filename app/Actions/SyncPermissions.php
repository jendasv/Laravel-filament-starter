<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Role;
use App\Support\PermissionRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates permissions from config/access.php and the super admin role,
 * and removes permissions that are no longer in the config.
 */
final class SyncPermissions
{
    /**
     * @return array{created: int, deleted: int}
     */
    public function handle(string $guard = 'web'): array
    {
        $wanted = PermissionRegistry::all();

        $existing = Permission::query()->where('guard_name', $guard)->pluck('name')->all();

        $toCreate = array_values(array_diff($wanted, $existing));
        $toDelete = array_values(array_diff($existing, $wanted));

        foreach ($toCreate as $name) {
            Permission::create(['name' => $name, 'guard_name' => $guard]);
        }

        if ($toDelete !== []) {
            Permission::query()->where('guard_name', $guard)->whereIn('name', $toDelete)->delete();
        }

        Role::findOrCreate((string) config('security.super_admin.role'), $guard);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['created' => count($toCreate), 'deleted' => count($toDelete)];
    }
}
