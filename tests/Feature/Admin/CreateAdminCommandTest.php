<?php

declare(strict_types=1);

use App\Actions\SyncPermissions;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    app(SyncPermissions::class)->handle();
});

it('creates an admin user from the command line', function (): void {
    $this->artisan('app:create-admin', ['--name' => 'Jane', '--email' => 'jane@example.com'])
        ->expectsQuestion('Password', 'long-enough-password')
        ->expectsChoice('Roles', ['super_admin'], ['super_admin'])
        ->assertSuccessful();

    $user = User::query()->where('email', 'jane@example.com')->sole();

    expect($user->isSuperAdmin())->toBeTrue();
});

it('rejects unknown roles', function (): void {
    $this->artisan('app:create-admin', ['--name' => 'Jane', '--email' => 'jane@example.com', '--role' => ['nope']])
        ->expectsQuestion('Password', 'long-enough-password')
        ->assertFailed();

    expect(User::query()->count())->toBe(0);
});

it('syncs permissions from config', function (): void {
    config()->set('access.permissions.invoice', ['view_any']);

    $this->artisan('permissions:sync')->assertSuccessful();

    expect(Permission::findByName('invoice.view_any'))->not->toBeNull();
});
