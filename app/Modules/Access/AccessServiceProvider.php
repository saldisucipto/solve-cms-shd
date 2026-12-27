<?php

namespace App\Modules\Access;

use App\Modules\Access\Models\Role;
use App\Modules\Access\Policies\RolePolicy;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AccessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Views', 'access');

        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Gate::policy(Role::class, RolePolicy::class);

        Gate::before(function (mixed $user): ?bool {
            return $user instanceof User && $user->hasRole(Role::SUPER_ADMIN) ? true : null;
        });

        foreach ((array) config('cms.permissions', []) as $permissions) {
            foreach ((array) $permissions as $permission) {
                Gate::define(
                    $permission,
                    fn (mixed $user): bool => $user instanceof User && $user->hasPermission($permission),
                );
            }
        }
    }
}
