<?php

namespace Tests\Feature\Modules;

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
use Tests\TestCase;

class ModuleRegistrationTest extends TestCase
{
    public function test_module_providers_are_registered_explicitly(): void
    {
        $providers = require base_path('bootstrap/providers.php');

        foreach ($this->providers() as $provider) {
            $this->assertContains($provider, $providers);
        }
    }

    public function test_module_view_namespaces_are_registered(): void
    {
        $hints = app('view')->getFinder()->getHints();

        foreach (['dashboard', 'users', 'access', 'content', 'media', 'taxonomy', 'navigation', 'settings', 'themes', 'seo'] as $namespace) {
            $this->assertArrayHasKey($namespace, $hints);
        }
    }

    private function providers(): array
    {
        return [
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
    }
}
