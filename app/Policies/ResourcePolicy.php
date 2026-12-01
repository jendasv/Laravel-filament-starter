<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\PermissionRegistry;

/**
 * Maps the standard policy methods to "{resource}.{ability}" permissions.
 * Super admins never reach these methods (Gate::before in AuthServiceProvider).
 *
 * Child policies may override a method and add an optional record parameter.
 */
abstract class ResourcePolicy
{
    abstract protected function resource(): string;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view_any');
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'delete_any');
    }

    public function restore(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    public function forceDelete(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    protected function allows(User $user, string $ability): bool
    {
        return $user->is_active
            && $user->checkPermissionTo(PermissionRegistry::name($this->resource(), $ability));
    }
}
