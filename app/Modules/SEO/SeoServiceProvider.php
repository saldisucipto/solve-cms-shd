<?php

namespace App\Modules\SEO;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\SEO\Models\SeoMetadata;
use App\Modules\SEO\Services\SeoSlugObserver;
use App\Modules\SEO\Services\SitemapGenerator;
use App\Modules\Settings\Models\Setting;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Support\ServiceProvider;

final class SeoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Resources/Views', 'seo');

        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        $slugObserver = $this->app->make(SeoSlugObserver::class);

        foreach ([Page::class, Post::class, Category::class, Tag::class] as $model) {
            $model::updated(function ($content) use ($slugObserver): void {
                $slugObserver->updated($content);
            });

            $model::saved(function (): void {
                $this->app->make(SitemapGenerator::class)->flush();
            });

            $model::deleted(function (): void {
                $this->app->make(SitemapGenerator::class)->flush();
            });
        }

        SeoMetadata::saved(fn () => $this->app->make(SitemapGenerator::class)->flush());
        SeoMetadata::deleted(fn () => $this->app->make(SitemapGenerator::class)->flush());
        Setting::saved(fn () => $this->app->make(SitemapGenerator::class)->flush());
        Setting::deleted(fn () => $this->app->make(SitemapGenerator::class)->flush());
    }
}
