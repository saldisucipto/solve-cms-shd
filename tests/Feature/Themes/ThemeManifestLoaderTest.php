<?php

namespace Tests\Feature\Themes;

use App\Modules\Themes\Manifest\ThemeManifestException;
use App\Modules\Themes\Manifest\ThemeManifestLoader;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeManifestLoaderTest extends TestCase
{
    use InteractsWithThemes;

    private function loader(): ThemeManifestLoader
    {
        return new ThemeManifestLoader('1.1', '1.0.0', '8.3.0');
    }

    public function test_it_loads_a_valid_stps_manifest(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme');

        $manifest = $this->loader()->load($path, 'test-theme');

        $this->assertSame('test-theme', $manifest->slug);
        $this->assertSame('Test Theme', $manifest->name);
        $this->assertSame('1.0.0', $manifest->version);
        $this->assertSame('1.1', $manifest->specVersion);
        $this->assertSame('>=1.0.0', $manifest->cmsRequirement);
        $this->assertSame($path.'/views', $manifest->viewPath());
        $this->assertTrue($manifest->hasLayout());
        $this->assertFalse($manifest->bundled);
    }

    public function test_it_rejects_invalid_json(): void
    {
        $root = $this->tempThemeDirectory();
        mkdir($root.'/broken/views/layouts', 0755, true);
        file_put_contents($root.'/broken/theme.json', '{"name":');

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('invalid JSON');

        $this->loader()->load($root.'/broken', 'broken');
    }

    public function test_it_rejects_missing_required_fields(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme');
        file_put_contents($path.'/theme.json', json_encode([
            'name' => 'No Slug',
            'version' => '1.0.0',
            'spec_version' => '1.1',
        ]));

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('"slug"');

        $this->loader()->load($path, 'test-theme');
    }

    public function test_it_rejects_a_slug_mismatch(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme');

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('does not match');

        $this->loader()->load($path, 'other-theme');
    }

    public function test_it_rejects_unsupported_specification_versions(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme', ['spec_version' => '1.0']);

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('Unsupported theme specification');

        $this->loader()->load($path, 'test-theme');
    }

    public function test_it_rejects_incompatible_cms_versions(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme', ['requires' => ['cms' => '>=2.0.0']]);

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('requires CMS');

        $this->loader()->load($path, 'test-theme');
    }

    public function test_it_rejects_incompatible_php_versions(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme', ['requires' => ['php' => '>=99.0']]);

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('requires PHP');

        $this->loader()->load($path, 'test-theme');
    }

    public function test_it_rejects_unsafe_manifest_paths(): void
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'test-theme');
        $manifest = $this->themeManifest(['views' => '../outside']);
        file_put_contents($path.'/theme.json', json_encode($manifest));

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('unsafe path');

        $this->loader()->load($path, 'test-theme');
    }

    public function test_it_rejects_themes_without_a_layout(): void
    {
        $root = $this->tempThemeDirectory();
        $this->createTheme($root, 'test-theme');
        unlink($root.'/test-theme/views/layouts/app.blade.php');

        $this->expectException(ThemeManifestException::class);
        $this->expectExceptionMessage('missing views/layouts/app.blade.php');

        $this->loader()->load($root.'/test-theme', 'test-theme');
    }
}
