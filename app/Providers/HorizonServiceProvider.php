<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // Always use the gate, also locally (Horizon allows everybody in "local" by default).
        Horizon::auth(fn (Request $request): bool => Gate::forUser($request->user())->check('viewHorizon'));
    }

    /**
     * Access for users signed in to the admin with the "system.view_horizon" permission.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', fn (?User $user = null): bool => $user !== null
            && $user->is_active
            && $user->can('system.view_horizon'));
    }
}
