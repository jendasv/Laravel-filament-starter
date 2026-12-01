<?php

declare(strict_types=1);

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;

it('redirects guests to the login page', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('shows the login page without a registration link', function (): void {
    $this->get('/admin/login')
        ->assertOk()
        ->assertDontSee('/admin/register');

    $this->get('/admin/register')->assertNotFound();
});

it('denies the panel to users without a role', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('denies the panel to inactive users', function (): void {
    $this->actingAs(User::factory()->inactive()->superAdmin()->create())
        ->get('/admin')
        ->assertForbidden();
});

it('lets a super admin manage users and roles', function (): void {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin);

    $this->get(UserResource::getUrl('index'))->assertOk();
    $this->get(UserResource::getUrl('create'))->assertOk();
    $this->get(UserResource::getUrl('edit', ['record' => $admin]))->assertOk();
    $this->get(RoleResource::getUrl('index'))->assertOk();
    $this->get(RoleResource::getUrl('create'))->assertOk();
});

it('limits resources to the granted permissions', function (): void {
    $editor = User::factory()->withPermissions(['user.view_any', 'user.view'])->create();

    $this->actingAs($editor);

    $this->get('/admin')->assertOk();
    $this->get(UserResource::getUrl('index'))->assertOk();
    $this->get(UserResource::getUrl('create'))->assertForbidden();
    $this->get(RoleResource::getUrl('index'))->assertForbidden();
});
