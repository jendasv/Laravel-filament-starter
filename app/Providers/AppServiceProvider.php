<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\ReadOnlyResourcePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;
use Spatie\Health\Checks\Checks\BackupsCheck;
use Spatie\Health\Checks\Checks\CacheCheck;
use Spatie\Health\Checks\Checks\DatabaseCheck;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\HorizonCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Checks\Checks\RedisCheck;
use Spatie\Health\Checks\Checks\ScheduleCheck;
use Spatie\Health\Checks\Checks\UsedDiskSpaceCheck;
use Spatie\Health\Facades\Health;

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

        $this->configureHealthChecks($isProduction);

        RateLimiter::for('csp-reports', fn (Request $request): Limit => Limit::perMinute(30)->by((string) $request->ip()));
    }

    private function configureAuthorization(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);

        // Super admins may do everything, except a few actions that would lock everybody out
        // and writing to read-only records (logs). Those fall through to the policy.
        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (! $user->is_active || ! $user->isSuperAdmin()) {
                return null;
            }

            $record = $arguments[0] ?? null;

            $policy = ($record instanceof Model || (is_string($record) && class_exists($record)))
                ? Gate::getPolicyFor($record)
                : null;

            if ($policy instanceof ReadOnlyResourcePolicy && ! in_array($ability, ['viewAny', 'view'], true)) {
                return null;
            }

            $isSelfDelete = $ability === 'delete' && $record instanceof User && $record->is($user);
            $isSuperAdminRoleChange = in_array($ability, ['update', 'delete'], true)
                && $record instanceof Role
                && $record->isSuperAdmin();

            return ! ($isSelfDelete || $isSuperAdminRoleChange);
        });
    }

    private function configureHealthChecks(bool $isProduction): void
    {
        Health::checks([
            DatabaseCheck::new(),
            RedisCheck::new(),
            CacheCheck::new(),
            UsedDiskSpaceCheck::new()
                ->warnWhenUsedSpaceIsAbovePercentage(75)
                ->failWhenUsedSpaceIsAbovePercentage(90),
            ScheduleCheck::new()->heartbeatMaxAgeInMinutes(2),
            HorizonCheck::new(),
            BackupsCheck::new()
                ->onDisk('backups')
                ->locatedAt((string) config('backup.backup.name'))
                ->youngestBackShouldHaveBeenMadeBefore(now()->subHours(26)),
            DebugModeCheck::new()->if($isProduction),
            EnvironmentCheck::new()->if($isProduction),
            OptimizedAppCheck::new()->if($isProduction),
        ]);
    }
}
