<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/**
 * Creates (or updates, matched by e-mail) an admin user and syncs their roles.
 */
final class CreateAdminUser
{
    /**
     * @param  list<string>  $roles
     */
    public function handle(
        string $name,
        string $email,
        #[SensitiveParameter] string $password,
        array $roles,
    ): User {
        return DB::transaction(function () use ($name, $email, $password, $roles): User {
            $user = User::query()->updateOrCreate(
                ['email' => mb_strtolower($email)],
                ['name' => $name, 'password' => $password, 'is_active' => true],
            );

            $user->email_verified_at ??= now();
            $user->save();

            $user->syncRoles($roles);

            return $user;
        });
    }
}
