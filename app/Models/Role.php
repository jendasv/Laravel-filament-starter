<?php

declare(strict_types=1);

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 */
class Role extends SpatieRole
{
    public function isSuperAdmin(): bool
    {
        return $this->name === config('security.super_admin.role');
    }
}
