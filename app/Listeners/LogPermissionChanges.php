<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Pivot changes (roles of a user, permissions of a role) are not model events,
 * so they are written to the activity log here.
 */
class LogPermissionChanges
{
    public function handleRoleAttached(RoleAttachedEvent $event): void
    {
        $this->log($event->model, 'roles attached', 'roles', $this->roleNames($event->rolesOrIds));
    }

    public function handleRoleDetached(RoleDetachedEvent $event): void
    {
        $this->log($event->model, 'roles detached', 'roles', $this->roleNames($event->rolesOrIds));
    }

    public function handlePermissionAttached(PermissionAttachedEvent $event): void
    {
        $this->log($event->model, 'permissions attached', 'permissions', $this->permissionNames($event->permissionsOrIds));
    }

    public function handlePermissionDetached(PermissionDetachedEvent $event): void
    {
        $this->log($event->model, 'permissions detached', 'permissions', $this->permissionNames($event->permissionsOrIds));
    }

    /**
     * @param  list<string>  $names
     */
    private function log(Model $subject, string $description, string $key, array $names): void
    {
        if ($names === []) {
            return;
        }

        activity('access')
            ->performedOn($subject)
            ->event($description)
            ->withProperties([$key => $names])
            ->log($description);
    }

    /**
     * @return list<string>
     */
    private function roleNames(mixed $rolesOrIds): array
    {
        return $this->names(Role::class, $rolesOrIds);
    }

    /**
     * @return list<string>
     */
    private function permissionNames(mixed $permissionsOrIds): array
    {
        return $this->names(Permission::class, $permissionsOrIds);
    }

    /**
     * @param  class-string<Role|Permission>  $model
     * @return list<string>
     */
    private function names(string $model, mixed $items): array
    {
        $items = Collection::wrap($items instanceof Collection ? $items->all() : $items);

        $ids = $items->filter(fn (mixed $item): bool => is_int($item) || is_string($item))->values()->all();
        $names = $items->filter(fn (mixed $item): bool => $item instanceof Model)
            ->map(fn (Model $item): string => (string) $item->getAttribute('name'));

        if ($ids !== []) {
            $names = $names->merge($model::query()->whereKey($ids)->pluck('name'));
        }

        /** @var list<string> */
        return $names->map(fn (mixed $name): string => (string) $name)->unique()->sort()->values()->all();
    }
}
