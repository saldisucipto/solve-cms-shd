<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeInstallationTest extends TestCase
{
    use InteractsWithAccess, InteractsWithThemes, RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
        $this->seed(SettingsSeeder::class);

        $this->root = $this->tempThemeDirectory();

        config([
            'cms.themes.paths.installed' => $this->root.'/themes',
            'cms.themes.paths.public' => $this->root.'/public',
            'cms.themes.paths.backups' => $this->root.'/backups',
            'cms.themes.paths.staging' => $this->root.'/staging',
        ]);
    }

    public function test_super_admin_can_install_a_theme_without_activating_it(): void
    {
        $response = $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', [
                'package' => $this->themeZip('corporate', ['name' => 'Corporate']),
            ]);

        $response->assertRedirect(route('admin.themes.index'));
        $response->assertSessionHas('status', 'Theme installed: Corporate (not activated).');

        $this->assertFileExists($this->root.'/themes/corporate/theme.json');
        $this->assertFileExists($this->root.'/themes/corporate/views/home.blade.php');
        $this->assertFileExists($this->root.'/public/corporate/css/theme.css');
        $this->assertSame('default', app(SettingsService::class)->get('active_theme'));

        $this->actingAs($this->superAdmin())
            ->get('/admin/appearance/themes')
            ->assertOk()
            ->assertSee('Corporate')
            ->assertSee('default');
    }

    public function test_duplicate_theme_slug_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', ['package' => $this->themeZip('corporate')])
            ->assertRedirect(route('admin.themes.index'));

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', ['package' => $this->themeZip('corporate')])
            ->assertSessionHasErrors('package');

        $this->assertFileExists($this->root.'/themes/corporate/theme.json');
    }

    public function test_invalid_manifest_is_rejected_and_staging_is_cleaned(): void
    {
        $package = $this->themeZip('broken', ['spec_version' => '0.9']);

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', ['package' => $package])
            ->assertSessionHasErrors('package');

        $this->assertDirectoryDoesNotExist($this->root.'/themes/broken');

        $staging = glob($this->root.'/staging/*') ?: [];
        $this->assertSame([], $staging);
    }

    public function test_zip_path_traversal_is_rejected(): void
    {
        $archive = $this->zipArchive([
            'theme.json' => json_encode($this->themeManifest(['slug' => 'evil'])),
            'views/layouts/app.blade.php' => 'layout',
            'views/home.blade.php' => 'home',
            '../../escaped.txt' => 'evil',
        ], 'evil');

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', [
                'package' => new UploadedFile($archive, 'evil.zip', 'application/zip', null, true),
            ])
            ->assertSessionHasErrors('package');

        $this->assertDirectoryDoesNotExist($this->root.'/themes/evil');
        $this->assertFileDoesNotExist($this->root.'/escaped.txt');
    }

    public function test_theme_package_must_contain_theme_manifest(): void
    {
        $archive = $this->zipArchive(['readme.txt' => 'nothing here'], 'empty');

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', [
                'package' => new UploadedFile($archive, 'empty.zip', 'application/zip', null, true),
            ])
            ->assertSessionHasErrors('package');

        $this->assertDirectoryDoesNotExist($this->root.'/themes/empty');
    }

    public function test_editor_cannot_access_theme_manager_or_install_themes(): void
    {
        $this->actingAs($this->editor())
            ->get('/admin/appearance/themes')
            ->assertForbidden();

        $this->actingAs($this->editor())
            ->post('/admin/appearance/themes', ['package' => $this->themeZip('corporate')])
            ->assertForbidden();

        $this->assertDirectoryDoesNotExist($this->root.'/themes/corporate');
    }

    public function test_administrator_can_manage_themes(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/appearance/themes')
            ->assertOk()
            ->assertSee('Install theme');
    }

    public function test_guest_cannot_access_theme_manager(): void
    {
        $this->get('/admin/appearance/themes')->assertRedirect('/admin/login');
    }

    public function test_theme_details_page_shows_metadata_and_backups_section(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', [
                'package' => $this->themeZip('corporate', ['name' => 'Corporate', 'author' => 'Solve Labs']),
            ]);

        $this->actingAs($this->superAdmin())
            ->get('/admin/appearance/themes/corporate')
            ->assertOk()
            ->assertSee('Corporate')
            ->assertSee('Solve Labs')
            ->assertSee('Backups')
            ->assertSee('Update theme');
    }

    public function test_theme_screenshot_is_served_only_to_authorized_users(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII=');

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', [
                'package' => $this->themeZip('corporate', ['screenshot' => 'screenshot.png'], ['screenshot.png' => $png]),
            ]);

        $this->actingAs($this->superAdmin())
            ->get('/admin/appearance/themes/corporate/screenshot')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        auth()->logout();

        $this->get('/admin/appearance/themes/corporate/screenshot')
            ->assertRedirect('/admin/login');
    }
}
