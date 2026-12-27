<?php

namespace Tests\Feature\Themes;

use App\Modules\Themes\Manifest\ThemeManifestLoader;
use App\Modules\Themes\Services\ThemeRegistry;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeRegistryTest extends TestCase
{
    use InteractsWithThemes;

    private function registry(string $installed, ?string $bundled = null): ThemeRegistry
    {
        return new ThemeRegistry(
            new ThemeManifestLoader('1.1', '1.0.0', '8.3.0'),
            [
                'installed' => $installed,
                'bundled' => $bundled ?? resource_path('views/themes'),
            ],
        );
    }

    public function test_it_discovers_the_bundled_default_theme(): void
    {
        $registry = $this->registry($this->tempThemeDirectory());

        $theme = $registry->find('default');

        $this->assertNotNull($theme);
        $this->assertSame('default', $theme->slug);
        $this->assertSame(resource_path('views/themes/default'), $theme->rootPath);
        $this->assertTrue($theme->bundled);
        $this->assertSame('1.1', $theme->specVersion);
    }

    public function test_it_discovers_installed_themes(): void
    {
        $installed = $this->tempThemeDirectory();
        $this->createTheme($installed, 'corporate');

        $registry = $this->registry($installed);

        $theme = $registry->find('corporate');

        $this->assertNotNull($theme);
        $this->assertFalse($theme->bundled);
        $this->assertSame($installed.'/corporate', $theme->rootPath);
    }

    public function test_it_ignores_installed_themes_without_a_manifest(): void
    {
        $installed = $this->tempThemeDirectory();
        mkdir($installed.'/incomplete/views/layouts', 0755, true);
        file_put_contents($installed.'/incomplete/views/layouts/app.blade.php', 'layout');

        $registry = $this->registry($installed);

        $this->assertNull($registry->find('incomplete'));
        $this->assertArrayHasKey('incomplete', $registry->errors());
    }

    public function test_it_accepts_legacy_bundled_themes_without_a_manifest(): void
    {
        $bundled = $this->tempThemeDirectory();
        mkdir($bundled.'/legacy/views/layouts', 0755, true);
        file_put_contents($bundled.'/legacy/views/layouts/app.blade.php', 'layout');

        $registry = $this->registry($this->tempThemeDirectory(), $bundled);

        $theme = $registry->find('legacy');

        $this->assertNotNull($theme);
        $this->assertTrue($theme->legacy);
    }

    public function test_installed_slug_takes_precedence_over_bundled_themes(): void
    {
        $installed = $this->tempThemeDirectory();
        $bundled = $this->tempThemeDirectory();
        $this->createTheme($bundled, 'default', ['name' => 'Bundled Default']);
        $this->createTheme($installed, 'default', ['name' => 'Installed Default']);

        $theme = $this->registry($installed, $bundled)->find('default');

        $this->assertNotNull($theme);
        $this->assertSame('Installed Default', $theme->name);
    }

    public function test_it_falls_back_to_a_bundled_theme_when_an_installed_copy_is_invalid(): void
    {
        $installed = $this->tempThemeDirectory();
        $bundled = $this->tempThemeDirectory();
        $this->createTheme($bundled, 'default', ['name' => 'Bundled Default']);
        mkdir($installed.'/default', 0755, true);
        file_put_contents($installed.'/default/theme.json', '{"broken":');

        $theme = $this->registry($installed, $bundled)->find('default');

        $this->assertNotNull($theme);
        $this->assertSame('Bundled Default', $theme->name);
    }

    public function test_it_rejects_traversal_slugs(): void
    {
        $registry = $this->registry($this->tempThemeDirectory());

        $this->assertNull($registry->find('../evil'));
        $this->assertNull($registry->find('Default'));
        $this->assertFalse($registry->has('../evil'));
    }

    public function test_it_lists_all_valid_themes(): void
    {
        $installed = $this->tempThemeDirectory();
        $this->createTheme($installed, 'corporate');
        $this->createTheme($installed, 'portfolio');

        $themes = $this->registry($installed)->all();

        $this->assertArrayHasKey('default', $themes);
        $this->assertArrayHasKey('corporate', $themes);
        $this->assertArrayHasKey('portfolio', $themes);
    }
}
