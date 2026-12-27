<?php

namespace Tests\Feature\Frontend;

use App\Modules\Settings\Services\SettingsService;
use App\Services\Theme\ThemeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_theme_is_resolved_when_installed(): void
    {
        $resolver = app(ThemeResolver::class);

        $this->assertSame('default', $resolver->current());
        $this->assertSame(resource_path('views/themes/default'), $resolver->path());
        $this->assertTrue($resolver->isValid('default'));
    }

    public function test_invalid_theme_setting_falls_back_to_default(): void
    {
        app(SettingsService::class)->setMany(['active_theme' => 'missing-theme']);

        $resolver = app(ThemeResolver::class);

        $this->assertSame('missing-theme', $resolver->configured());
        $this->assertSame('default', $resolver->current());
        $this->assertFalse($resolver->isValid('missing-theme'));
    }

    public function test_traversal_theme_name_is_rejected(): void
    {
        $resolver = app(ThemeResolver::class);

        $this->assertFalse($resolver->isValid('../evil'));
        $this->assertFalse($resolver->isValid('Default'));
    }

    public function test_frontend_renders_default_theme_when_configured_theme_is_invalid(): void
    {
        $this->withoutVite();

        app(SettingsService::class)->setMany(['active_theme' => 'missing-theme']);

        $this->get('/')->assertOk();
    }

    public function test_valid_custom_theme_directory_is_resolved(): void
    {
        $path = resource_path('views/themes/test-theme');
        mkdir($path.'/layouts', 0755, true);
        file_put_contents($path.'/layouts/app.blade.php', 'test');

        try {
            app(SettingsService::class)->setMany(['active_theme' => 'test-theme']);

            $resolver = app(ThemeResolver::class);

            $this->assertSame('test-theme', $resolver->current());
            $this->assertSame($path, $resolver->path());
        } finally {
            @unlink($path.'/layouts/app.blade.php');
            @rmdir($path.'/layouts');
            @rmdir($path);
        }
    }
}
