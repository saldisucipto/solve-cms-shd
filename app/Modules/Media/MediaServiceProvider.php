<?php

namespace App\Modules\Media;

use App\Modules\Media\Models\Media;
use App\Modules\Media\Policies\MediaPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class MediaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Views', 'media');

        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Gate::policy(Media::class, MediaPolicy::class);
    }
}
