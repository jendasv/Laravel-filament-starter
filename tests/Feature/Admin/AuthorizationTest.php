<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;

it('protects super admins from regular user managers', function (): void {
    $manager = User::factory()->withPermissions(['user.update', 'user.delete', 'user.reset_mfa'])->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $regular = User::factory()->create();

    expect($manager->can('update', $superAdmin))->toBeFalse()
        ->and($manager->can('delete', $superAdmin))->toBeFalse()
        ->and($manager->can('resetMfa', $superAdmin))->toBeFalse()
        ->and($manager->can('update', $regular))->toBeTrue()
        ->and($manager->can('delete', $regular))->toBeTrue();
});

it('prevents deleting your own account, even as super admin', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $manager = User::factory()->withPermissions(['user.delete'])->create();

    expect($superAdmin->can('delete', $superAdmin))->toBeFalse()
        ->and($manager->can('delete', $manager))->toBeFalse()
        ->and($superAdmin->can('delete', $manager))->toBeTrue();
});

it('never allows changing or deleting the super admin role', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $role = Role::findByName((string) config('security.super_admin.role'));

    expect($superAdmin->can('update', $role))->toBeFalse()
        ->and($superAdmin->can('delete', $role))->toBeFalse()
        ->and($superAdmin->can('update', Role::findOrCreate('editor')))->toBeTrue();
});

it('ignores permissions of inactive users', function (): void {
    $user = User::factory()->inactive()->withPermissions(['user.view_any'])->create();

    expect($user->can('viewAny', User::class))->toBeFalse();
});
