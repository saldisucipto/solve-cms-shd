<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Services\ThemeManager;
use App\Services\Theme\ThemeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;
use ZipArchive;

class ThemeLifecycleTest extends TestCase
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

    public function test_theme_can_be_activated_and_renders_the_frontend(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/activate')
            ->assertRedirect(route('admin.themes.index'))
            ->assertSessionHas('status');

        $this->assertSame('corporate', app(SettingsService::class)->get('active_theme'));
        $this->assertSame('corporate', app(ThemeResolver::class)->current());

        $this->get('/')->assertOk()->assertSee('corporate home');
    }

    public function test_activating_an_invalid_theme_keeps_the_previous_theme_active(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes/missing-theme/activate')
            ->assertSessionHasErrors('theme');

        $this->assertSame('default', app(SettingsService::class)->get('active_theme'));
        $this->assertSame('default', app(ThemeResolver::class)->current());
    }

    public function test_activation_failure_keeps_the_previous_theme_active(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        File::deleteDirectory($this->root.'/public/corporate');
        file_put_contents($this->root.'/public/corporate', 'blocked');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/activate')
            ->assertSessionHasErrors('theme');

        $this->assertSame('default', app(SettingsService::class)->get('active_theme'));
    }

    public function test_updating_a_theme_creates_a_backup_and_replaces_the_source(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);
        $this->actingAs($admin)->post('/admin/appearance/themes/corporate/activate');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/update', [
                'package' => $this->themeZip('corporate', ['version' => '2.0.0']),
            ])
            ->assertRedirect(route('admin.themes.show', 'corporate'))
            ->assertSessionHas('status', 'Theme updated to version 2.0.0.');

        $manifest = app(ThemeManager::class)->find('corporate');
        $this->assertSame('2.0.0', $manifest->version);
        $this->assertDirectoryExists($this->root.'/backups/corporate/1.0.0');
        $this->assertSame('corporate', app(SettingsService::class)->get('active_theme'));
        $this->get('/')->assertOk()->assertSee('corporate home v2.0.0');
    }

    public function test_update_rejects_a_mismatched_slug(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/update', [
                'package' => $this->themeZip('other-theme', ['version' => '2.0.0']),
            ])
            ->assertSessionHasErrors('package');

        $this->assertSame('1.0.0', app(ThemeManager::class)->find('corporate')->version);
        $this->assertDirectoryDoesNotExist($this->root.'/themes/other-theme');
    }

    public function test_update_rolls_back_when_asset_publishing_fails(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        File::deleteDirectory($this->root.'/public/corporate');
        file_put_contents($this->root.'/public/corporate', 'blocked');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/update', [
                'package' => $this->themeZip('corporate', ['version' => '2.0.0']),
            ])
            ->assertSessionHasErrors('package');

        $this->assertSame('1.0.0', app(ThemeManager::class)->find('corporate')->version);
        $this->assertFileExists($this->root.'/themes/corporate/theme.json');
    }

    public function test_backup_can_be_restored(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/backups')
            ->assertRedirect(route('admin.themes.show', 'corporate'));

        $this->assertDirectoryExists($this->root.'/backups/corporate/1.0.0');

        $this->actingAs($admin)->post('/admin/appearance/themes/corporate/update', [
            'package' => $this->themeZip('corporate', ['version' => '2.0.0']),
        ]);

        $this->assertSame('2.0.0', app(ThemeManager::class)->find('corporate')->version);

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/corporate/backups/1.0.0/restore')
            ->assertRedirect(route('admin.themes.show', 'corporate'))
            ->assertSessionHas('status', 'Theme restored from backup.');

        $this->assertSame('1.0.0', app(ThemeManager::class)->find('corporate')->version);
        $this->assertFileExists($this->root.'/public/corporate/css/theme.css');
    }

    public function test_backup_retention_keeps_only_the_configured_maximum(): void
    {
        config(['cms.themes.max_backups' => 2]);

        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $manager = app(ThemeManager::class);

        for ($i = 0; $i < 3; $i++) {
            $manager->backup('corporate');
        }

        $this->assertCount(2, $manager->backups('corporate'));
    }

    public function test_active_theme_cannot_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);
        $this->actingAs($admin)->post('/admin/appearance/themes/corporate/activate');

        $this->actingAs($admin)
            ->delete('/admin/appearance/themes/corporate')
            ->assertSessionHasErrors('theme');

        $this->assertDirectoryExists($this->root.'/themes/corporate');
        $this->assertDirectoryExists($this->root.'/public/corporate');
    }

    public function test_inactive_theme_can_be_deleted_with_its_assets_and_backups(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);
        app(ThemeManager::class)->backup('corporate');

        $this->actingAs($admin)
            ->delete('/admin/appearance/themes/corporate')
            ->assertRedirect(route('admin.themes.index'))
            ->assertSessionHas('status', 'Theme deleted.');

        $this->assertDirectoryDoesNotExist($this->root.'/themes/corporate');
        $this->assertDirectoryDoesNotExist($this->root.'/public/corporate');
        $this->assertDirectoryDoesNotExist($this->root.'/backups/corporate');
    }

    public function test_bundled_default_theme_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin())
            ->delete('/admin/appearance/themes/default')
            ->assertSessionHasErrors('theme');

        $this->assertDirectoryExists(resource_path('views/themes/default'));
    }

    public function test_export_produces_an_importable_archive_without_sensitive_files(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin, [], [
            '.env' => 'APP_KEY=secret',
            'vendor/evil.php' => '<?php',
            'backup.sql' => 'select 1',
            '.git/config' => 'secret',
        ]);

        $response = $this->actingAs($admin)->get('/admin/appearance/themes/corporate/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $exportPath = $response->baseResponse->getFile()->getPathname();
        $copy = $this->tempThemeDirectory().'/exported.zip';
        copy($exportPath, $copy);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($copy) === true);

        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('theme.json', $names);
        $this->assertContains('assets/css/theme.css', $names);
        $this->assertNotContains('.env', $names);
        $this->assertNotContains('vendor/evil.php', $names);
        $this->assertNotContains('backup.sql', $names);
        $this->assertNotContains('.git/config', $names);

        $this->actingAs($admin)->delete('/admin/appearance/themes/corporate');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes', [
                'package' => new UploadedFile($copy, 'corporate.zip', 'application/zip', null, true),
            ])
            ->assertRedirect(route('admin.themes.index'));

        $this->assertSame('1.0.0', app(ThemeManager::class)->find('corporate')->version);
    }

    private function installTheme(string $slug, $admin, array $manifestOverrides = [], array $extraFiles = []): self
    {
        $this->actingAs($admin)
            ->post('/admin/appearance/themes', [
                'package' => $this->themeZip($slug, $manifestOverrides, $extraFiles),
            ])
            ->assertRedirect(route('admin.themes.index'));

        return $this;
    }
}
