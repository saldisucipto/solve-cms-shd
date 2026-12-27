<?php

namespace App\Modules\Navigation;

use App\Modules\Navigation\Models\Menu;
use App\Modules\Navigation\Policies\MenuPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class NavigationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Views', 'navigation');

        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Gate::policy(Menu::class, MenuPolicy::class);
    }
}
