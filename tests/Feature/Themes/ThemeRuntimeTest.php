<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Services\ThemeContext;
use App\Services\Theme\ThemeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeRuntimeTest extends TestCase
{
    use InteractsWithThemes, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
    }

    public function test_active_installed_theme_renders_the_frontend(): void
    {
        $installed = $this->tempThemeDirectory();
        $this->createTheme(
            $installed,
            'corporate',
            ['name' => 'Corporate', 'version' => '1.2.0'],
            "@extends('theme::layouts.app')\n\n@section('content')\nCorporate home\n@endsection",
        );

        config(['cms.themes.paths.installed' => $installed]);
        app(SettingsService::class)->setMany(['active_theme' => 'corporate']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Corporate home');

        $this->assertSame('corporate', app(ThemeResolver::class)->current());
        $this->assertSame($installed.'/corporate', app(ThemeResolver::class)->path());
    }

    public function test_missing_active_theme_falls_back_to_the_bundled_default(): void
    {
        app(SettingsService::class)->setMany(['active_theme' => 'missing-theme']);

        $resolver = app(ThemeResolver::class);

        $this->assertSame('default', $resolver->current());
        $this->assertSame(resource_path('views/themes/default'), $resolver->path());
        $this->get('/')->assertOk()->assertSee('Latest posts');
    }

    public function test_theme_context_tracks_the_resolved_theme(): void
    {
        $resolver = app(ThemeResolver::class);

        $view = $resolver->view('home');
        $context = app(ThemeContext::class);

        $this->assertSame('theme::home', $view);
        $this->assertSame('default', $context->slug());
        $this->assertSame(resource_path('views/themes/default'), $context->rootPath());
        $this->assertTrue($context->has());
    }

    public function test_theme_assets_resolve_only_published_files(): void
    {
        $public = $this->tempThemeDirectory();
        mkdir($public.'/default/css', 0755, true);
        file_put_contents($public.'/default/css/theme.css', 'body {}');

        config(['cms.themes.paths.public' => $public]);

        $url = theme_asset('css/theme.css');

        $this->assertStringContainsString('/themes/default/css/theme.css?v=1.0.0', $url);
        $this->assertSame('', theme_asset('css/missing.css'));
        $this->assertSame('', theme_asset('../theme.css'));
        $this->assertSame('', theme_asset('/etc/passwd'));
    }

    public function test_internal_resources_theme_remains_a_valid_legacy_theme(): void
    {
        $path = resource_path('views/themes/test-theme');
        mkdir($path.'/layouts', 0755, true);
        file_put_contents($path.'/layouts/app.blade.php', 'test');

        try {
            app(SettingsService::class)->setMany(['active_theme' => 'test-theme']);

            $resolver = app(ThemeResolver::class);

            $this->assertTrue($resolver->isValid('test-theme'));
            $this->assertSame('test-theme', $resolver->current());
        } finally {
            @unlink($path.'/layouts/app.blade.php');
            @rmdir($path.'/layouts');
            @rmdir($path);
        }
    }
}
