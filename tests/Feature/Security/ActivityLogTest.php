<?php

declare(strict_types=1);

use App\Filament\Resources\Activities\ActivityResource;
use App\Models\Role;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

it('logs user changes without storing secrets', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $user = User::factory()->create(['name' => 'Before']);
    $user->update(['name' => 'After', 'password' => 'new-secret-password']);

    $activities = Activity::query()->where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->get();

    expect($activities->pluck('description')->all())->toContain('created', 'updated', 'password changed');

    $updated = $activities->firstWhere('description', 'updated');

    expect($updated->causer_id)->toBe($admin->id)
        ->and($updated->attribute_changes?->get('attributes'))->toBe(['name' => 'After']);

    expect(Activity::query()->get()->toJson())->not->toContain('new-secret-password')
        ->and(Activity::query()->get()->toJson())->not->toContain((string) $user->refresh()->getAuthPassword());
});

it('logs role assignments and permission changes', function (): void {
    $user = User::factory()->create();
    $role = Role::findOrCreate('editor');

    $user->assignRole($role);
    $role->givePermissionTo(Permission::findOrCreate('user.view_any'));

    expect(Activity::query()->where('description', 'roles attached')->sole()->properties?->get('roles'))->toBe(['editor'])
        ->and(Activity::query()->where('description', 'permissions attached')->sole()->properties?->get('permissions'))->toBe(['user.view_any']);
});

it('logs MFA being enabled and reset', function (): void {
    $user = User::factory()->create();

    $user->saveAppAuthenticationSecret('SECRETSECRETSECRET');
    $user->resetMfa();

    expect(Activity::query()->pluck('description')->all())->toContain('MFA enabled', 'MFA disabled')
        ->and(Activity::query()->get()->toJson())->not->toContain('SECRETSECRETSECRET');
});

it('shows the audit log to users with permission', function (): void {
    $this->actingAs(User::factory()->withPermissions(['activity.view_any'])->create())
        ->get(ActivityResource::getUrl('index'))->assertOk();
});

it('hides the audit log from users without permission', function (): void {
    $this->actingAs(User::factory()->withPermissions(['user.view_any'])->create())
        ->get(ActivityResource::getUrl('index'))->assertForbidden();
});
