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
            Gate::define($ability, function (User $user) use ($ability, $roles): bool {
                if (! $user->active || ! isset(config('access.roles')[$user->role])) {
                    return false;
                }
                if (isset(config('access.customizable')[$ability], $user->permission_overrides[$ability])) {
                    return $user->permission_overrides[$ability] === 'allow';
                }

                return in_array($user->role, $roles, true);
            });
        }
    }
}
