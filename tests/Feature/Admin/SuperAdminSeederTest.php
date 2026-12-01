<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\PermissionRegistry;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

it('creates the super admin from configuration', function (): void {
    config()->set('security.super_admin.email', 'Owner@Example.com');
    config()->set('security.super_admin.password', 'secret-password');

    $this->seed(SuperAdminSeeder::class);

    $user = User::query()->sole();

    expect($user->email)->toBe('owner@example.com')
        ->and(Hash::check('secret-password', $user->getAuthPassword()))->toBeTrue()
        ->and($user->isSuperAdmin())->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Permission::query()->count())->toBe(count(PermissionRegistry::all()));
});

it('is idempotent', function (): void {
    $this->seed(SuperAdminSeeder::class);
    $this->seed(SuperAdminSeeder::class);

    expect(User::query()->count())->toBe(1);
});

it('uses local defaults only outside production', function (): void {
    $this->seed(SuperAdminSeeder::class);

    expect(User::query()->sole()->email)->toBe('admin@example.com');
});

it('refuses to seed without credentials in production', function (): void {
    $this->app['env'] = 'production';

    // Called directly: `db:seed` would ask for confirmation in production.
    (new SuperAdminSeeder)->setContainer($this->app)->__invoke();
})->throws(RuntimeException::class, 'SUPER_ADMIN_EMAIL');
