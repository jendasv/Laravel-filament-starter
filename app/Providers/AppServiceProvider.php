<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $isProduction = $this->app->isProduction();

        // Catch lazy loading, unfillable attributes and missing attributes early.
        Model::shouldBeStrict(! $isProduction);

        // Destructive commands (migrate:fresh, db:wipe, …) are blocked in production.
        DB::prohibitDestructiveCommands($isProduction);

        Date::use(CarbonImmutable::class);

        Password::defaults(fn (): Password => $isProduction
            ? Password::min(12)->letters()->mixedCase()->numbers()->symbols()->uncompromised()
            : Password::min(8));

        $this->configureAuthorization();
    }

    private function configureAuthorization(): void
    {
        // Super admins may do everything, except a few actions that would lock everybody out.
        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (! $user->is_active || ! $user->isSuperAdmin()) {
                return null;
            }

            $record = $arguments[0] ?? null;

            $isSelfDelete = $ability === 'delete' && $record instanceof User && $record->is($user);
            $isSuperAdminRoleChange = in_array($ability, ['update', 'delete'], true)
                && $record instanceof Role
                && $record->isSuperAdmin();

            return ! ($isSelfDelete || $isSuperAdminRoleChange);
        });
    }
}
