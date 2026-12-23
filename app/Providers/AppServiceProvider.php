<?php

namespace App\Providers;

use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (array_keys(ActivityLog::AREAS) as $model) {
            $model::observe(ActivityLog::class);
        }
        foreach (config('access.permissions') as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => $user->active && in_array($user->role, $roles, true));
        }
    }
}
