<?php

use App\Modules\Access\AccessServiceProvider;
use App\Modules\Content\ContentServiceProvider;
use App\Modules\Dashboard\DashboardServiceProvider;
use App\Modules\Media\MediaServiceProvider;
use App\Modules\Navigation\NavigationServiceProvider;
use App\Modules\SEO\SeoServiceProvider;
use App\Modules\Settings\SettingsServiceProvider;
use App\Modules\Taxonomy\TaxonomyServiceProvider;
use App\Modules\Themes\ThemesServiceProvider;
use App\Modules\Users\UsersServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,

    DashboardServiceProvider::class,
    UsersServiceProvider::class,
    AccessServiceProvider::class,
    ContentServiceProvider::class,
    MediaServiceProvider::class,
    TaxonomyServiceProvider::class,
    NavigationServiceProvider::class,
    SettingsServiceProvider::class,
    ThemesServiceProvider::class,
    SeoServiceProvider::class,
];
