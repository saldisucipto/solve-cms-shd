<?php

namespace App\Modules\Themes;

use App\Modules\Themes\Manifest\ThemeManifestLoader;
use App\Modules\Themes\Schema\FieldRegistry;
use App\Modules\Themes\Schema\ThemeSchemaLoader;
use App\Modules\Themes\Services\SecureZipExtractor;
use App\Modules\Themes\Services\ThemeAssetResolver;
use App\Modules\Themes\Services\ThemeContext;
use App\Modules\Themes\Services\ThemeRegistry;
use App\Modules\Themes\Services\ThemeViewResolver;
use Illuminate\Support\ServiceProvider;

final class ThemesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once __DIR__.'/helpers.php';

        $this->app->bind(ThemeManifestLoader::class, function (): ThemeManifestLoader {
            return new ThemeManifestLoader(
                supportedSpecVersion: (string) config('cms.themes.spec_version', '1.1'),
                cmsVersion: (string) config('cms.version', '1.0.0'),
            );
        });

        $this->app->bind(ThemeRegistry::class, function (): ThemeRegistry {
            return new ThemeRegistry(
                $this->app->make(ThemeManifestLoader::class),
                [
                    'installed' => (string) config('cms.themes.paths.installed', storage_path('app/themes')),
                    'bundled' => (string) config('cms.themes.paths.bundled', resource_path('views/themes')),
                ],
            );
        });

        $this->app->bind(FieldRegistry::class);

        $this->app->bind(ThemeSchemaLoader::class, function (): ThemeSchemaLoader {
            return new ThemeSchemaLoader(
                $this->app->make(FieldRegistry::class),
                (string) config('cms.themes.schema_version', '1.0'),
            );
        });

        $this->app->bind(SecureZipExtractor::class, function (): SecureZipExtractor {
            return new SecureZipExtractor(
                maxFiles: (int) config('cms.themes.limits.max_files', 2000),
                maxFileBytes: (int) config('cms.themes.limits.max_file_bytes', 20971520),
                maxTotalBytes: (int) config('cms.themes.limits.max_total_bytes', 104857600),
                maxCompressionRatio: (int) config('cms.themes.limits.max_compression_ratio', 1000),
            );
        });

        $this->app->bind(ThemeViewResolver::class);
        $this->app->bind(ThemeAssetResolver::class);
        $this->app->scoped(ThemeContext::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Views', 'themes');

        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
    }
}
