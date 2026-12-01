<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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
    }
}
