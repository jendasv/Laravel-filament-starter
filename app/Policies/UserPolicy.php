<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy extends ResourcePolicy
{
    public function update(User $user, ?User $record = null): bool
    {
        return parent::update($user) && ! $this->isProtected($record);
    }

    public function delete(User $user, ?User $record = null): bool
    {
        // Nobody deletes their own account from the admin (avoids locking yourself out).
        return parent::delete($user)
            && ! $this->isProtected($record)
            && $record?->is($user) !== true;
    }

    public function resetMfa(User $user, ?User $record = null): bool
    {
        return $this->allows($user, 'reset_mfa') && ! $this->isProtected($record);
    }

    protected function resource(): string
    {
        return 'user';
    }

    /**
     * Super admin accounts can only be changed by super admins (who bypass policies).
     */
    private function isProtected(?User $record): bool
    {
        return $record?->isSuperAdmin() === true;
    }
}
