<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\CreateAdminUser;
use App\Models\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin {--name=} {--email=} {--role=* : Role name(s), defaults to the super admin role}')]
#[Description('Create (or update) an admin user who can log in to the Filament panel')]
class CreateAdminCommand extends Command
{
    public function handle(CreateAdminUser $createAdminUser): int
    {
        $name = $this->stringOption('name') ?? text('Name', required: true);
        $email = $this->stringOption('email') ?? text('E-mail', required: true, validate: ['email' => 'email']);
        $secret = password('Password', required: true, validate: ['password' => Password::defaults()]);

        /** @var list<string> $roles */
        $roles = $this->option('role');

        if ($roles === []) {
            $available = Role::query()->orderBy('name')->pluck('name')->all();
            $superAdmin = (string) config('security.super_admin.role');

            $roles = $available === [] || ! $this->input->isInteractive()
                ? [$superAdmin]
                : array_map(strval(...), array_values(multiselect('Roles', $available, default: [$superAdmin], required: true)));
        }

        $validator = Validator::make(
            ['email' => $email, 'roles' => $roles],
            ['email' => ['required', 'email'], 'roles.*' => ['exists:roles,name']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = $createAdminUser->handle($name, $email, $secret, $roles);

        $this->components->info("Admin {$user->email} saved with roles: ".implode(', ', $roles).'.');

        return self::SUCCESS;
    }

    private function stringOption(string $key): ?string
    {
        $value = $this->option($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
