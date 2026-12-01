<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\CreateAdminUser;
use App\Actions\SyncPermissions;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates the super admin from SUPER_ADMIN_* variables in .env (idempotent).
 * Outside local/testing the password has to be set explicitly.
 */
class SuperAdminSeeder extends Seeder
{
    private const string LOCAL_DEFAULT_EMAIL = 'admin@example.com';

    private const string LOCAL_DEFAULT_PASSWORD = 'password';

    public function run(SyncPermissions $syncPermissions, CreateAdminUser $createAdminUser): void
    {
        $syncPermissions->handle();

        $isLocal = app()->environment('local', 'testing');

        $email = config('security.super_admin.email') ?: ($isLocal ? self::LOCAL_DEFAULT_EMAIL : null);
        $password = config('security.super_admin.password') ?: ($isLocal ? self::LOCAL_DEFAULT_PASSWORD : null);

        if (! is_string($email) || ! is_string($password)) {
            throw new RuntimeException('Set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD in .env before seeding outside local.');
        }

        $createAdminUser->handle(
            name: (string) config('security.super_admin.name'),
            email: $email,
            password: $password,
            roles: [(string) config('security.super_admin.role')],
        );

        $this->command?->getOutput()->writeln("  Super admin: <info>{$email}</info>");
    }
}
