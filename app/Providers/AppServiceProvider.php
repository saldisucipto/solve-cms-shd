<?php

namespace App\Providers;

use App\Services\Theme\FrontendComposer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Blade::anonymousComponentPath(resource_path('views/admin/components'), 'admin');

        View::composer('theme::layouts.app', FrontendComposer::class);
    }
}
