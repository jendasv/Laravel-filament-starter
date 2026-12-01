<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * For logs and other records that are only ever written by the application.
 */
abstract class ReadOnlyResourcePolicy extends ResourcePolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
