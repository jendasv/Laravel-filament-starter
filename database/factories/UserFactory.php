<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Attach the super admin role (created on demand).
     */
    public function superAdmin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $role = Role::findOrCreate((string) config('security.super_admin.role'), 'web');
            $user->assignRole($role);
        });
    }

    /**
     * Attach a role that holds the given permissions (created on demand).
     *
     * @param  list<string>  $permissions
     */
    public function withPermissions(array $permissions, string $role = 'editor'): static
    {
        return $this->afterCreating(function (User $user) use ($permissions, $role): void {
            $roleModel = Role::findOrCreate($role, 'web');

            foreach ($permissions as $permission) {
                $roleModel->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }

            $user->assignRole($roleModel);
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
