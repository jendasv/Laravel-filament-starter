<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy extends ResourcePolicy
{
    public function update(User $user, ?Role $record = null): bool
    {
        return parent::update($user) && $record?->isSuperAdmin() !== true;
    }

    public function delete(User $user, ?Role $record = null): bool
    {
        return parent::delete($user) && $record?->isSuperAdmin() !== true;
    }

    protected function resource(): string
    {
        return 'role';
    }
}
