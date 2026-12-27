<?php

namespace Tests\Feature\Themes;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use App\Modules\Themes\Services\ThemeCustomizer;
use App\Modules\Themes\Services\ThemeManager;
use App\Modules\Themes\Services\ThemeRuntime;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeHardeningTest extends TestCase
{
    use InteractsWithAccess, InteractsWithThemes, RefreshDatabase;

    private string $root;

    private array $originalPaths;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
        $this->seed(SettingsSeeder::class);

        $this->originalPaths = (array) config('cms.themes.paths');
        $this->root = $this->tempThemeDirectory();

        config([
            'cms.themes.paths.installed' => $this->root.'/themes',
            'cms.themes.paths.public' => $this->root.'/public',
            'cms.themes.paths.backups' => $this->root.'/backups',
            'cms.themes.paths.staging' => $this->root.'/staging',
        ]);
    }

    public function test_theme_routes_enforce_granular_permissions(): void
    {
        $viewer = $this->userWithPermissions(['themes.view']);

        $this->actingAs($viewer)->get('/admin/appearance/themes')->assertOk();
        $this->actingAs($viewer)->get('/admin/appearance/themes/default')->assertOk();
        $this->actingAs($viewer)->get('/admin/appearance/themes/default/customize')->assertForbidden();
        $this->actingAs($viewer)->get('/admin/appearance/themes/default/export')->assertForbidden();
        $this->actingAs($viewer)->post('/admin/appearance/themes/default/activate')->assertForbidden();
        $this->actingAs($viewer)->post('/admin/appearance/themes/default/backups')->assertForbidden();
        $this->actingAs($viewer)->post('/admin/appearance/themes/default/backups/1.0.0/restore')->assertForbidden();
        $this->actingAs($viewer)->post('/admin/appearance/themes/default/customize/publish')->assertForbidden();
        $this->actingAs($viewer)->delete('/admin/appearance/themes/default')->assertForbidden();

        $previewUrl = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'default']);
        $this->actingAs($viewer)->get($previewUrl)->assertForbidden();

        $customizer = $this->userWithPermissions(['themes.customize']);

        $this->actingAs($customizer)->get('/admin/appearance/themes/default')->assertForbidden();
        $this->actingAs($customizer)->get('/admin/appearance/themes/default/customize')->assertOk();
        $this->actingAs($customizer)->post('/admin/appearance/themes/default/customize/publish')->assertForbidden();

        $previewer = $this->userWithPermissions(['themes.preview']);

        $this->actingAs($previewer)->get('/admin/appearance/themes')->assertForbidden();
        $this->actingAs($previewer)->get($previewUrl)->assertOk();
    }

    public function test_deleting_a_theme_removes_its_customization_rows(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        ThemeConfiguration::query()->create([
            'theme_slug' => 'corporate',
            'published_settings' => ['branding' => ['site_title' => 'Published']],
            'draft_settings' => ['branding' => ['site_title' => 'Draft']],
            'schema_version' => '1.0',
        ]);

        ThemeHomepageSection::query()->create([
            'theme_slug' => 'corporate',
            'section_key' => 'hero',
            'section_type' => 'hero',
            'draft_content' => ['heading' => 'Draft'],
            'draft_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->delete('/admin/appearance/themes/corporate')
            ->assertRedirect(route('admin.themes.index'));

        $this->assertDatabaseMissing('theme_configurations', ['theme_slug' => 'corporate']);
        $this->assertDatabaseMissing('theme_homepage_sections', ['theme_slug' => 'corporate']);
        $this->assertDirectoryDoesNotExist($this->root.'/themes/corporate');
    }

    public function test_stored_schema_version_mismatch_falls_back_and_blocks_publish(): void
    {
        ThemeConfiguration::query()->create([
            'theme_slug' => 'default',
            'published_settings' => ['branding' => ['site_title' => 'Legacy title']],
            'draft_settings' => ['branding' => ['site_title' => 'Legacy draft']],
            'schema_version' => '2.0',
        ]);

        $manifest = app(ThemeManager::class)->find('default');

        $this->assertSame('Solve CMS SHD', app(ThemeRuntime::class)->setting('branding.site_title'));
        $this->assertSame('Solve CMS SHD', app(ThemeCustomizer::class)->settingsValues($manifest)['branding']['site_title']);

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes/default/customize/publish')
            ->assertSessionHasErrors('theme');

        $this->assertSame('Legacy title', ThemeConfiguration::query()->where('theme_slug', 'default')->firstOrFail()->published_settings['branding']['site_title']);
    }

    public function test_asset_publishing_refuses_symlinked_public_paths(): void
    {
        if (! function_exists('symlink')) {
            $this->markTestSkipped('Symlinks are not supported.');
        }

        $admin = $this->superAdmin();
        $this->createTheme($this->root.'/themes', 'linked-theme');

        $external = $this->tempThemeDirectory();
        file_put_contents($external.'/keep.txt', 'keep');

        mkdir($this->root.'/public', 0755, true);
        symlink($external, $this->root.'/public/linked-theme');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/linked-theme/activate')
            ->assertSessionHasErrors('theme');

        $this->assertSame('default', app(SettingsService::class)->get('active_theme'));
        $this->assertFileExists($external.'/keep.txt');
        $this->assertTrue(is_link($this->root.'/public/linked-theme'));
    }

    public function test_preview_signature_is_bound_to_the_theme_path(): void
    {
        $admin = $this->superAdmin();

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'default']);
        $swapped = str_replace('/themes/default/preview', '/themes/corporate/preview', $url);

        $this->actingAs($admin)->get($swapped)->assertForbidden();
    }

    public function test_installation_errors_do_not_leak_filesystem_paths(): void
    {
        $manifest = $this->themeManifest([
            'slug' => 'no-schema',
            'settings' => 'config/settings.json',
            'homepage_sections' => 'config/homepage-sections.json',
        ]);

        $archive = $this->zipArchive([
            'theme.json' => json_encode($manifest),
            'views/layouts/app.blade.php' => 'layout',
            'views/home.blade.php' => 'home',
            'config/homepage-sections.json' => json_encode(['schema_version' => '1.0', 'sections' => []]),
        ], 'no-schema');

        $response = $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', [
                'package' => new UploadedFile($archive, 'no-schema.zip', 'application/zip', null, true),
            ])
            ->assertSessionHasErrors('package');

        $message = (string) session('errors')->first('package');

        $this->assertStringNotContainsString(storage_path(), $message);
        $this->assertStringNotContainsString(base_path(), $message);
        $this->assertStringNotContainsString($this->root, $message);
    }

    public function test_theme_paths_keep_source_outside_public_directory(): void
    {
        $this->assertStringStartsWith(storage_path('app/themes'), (string) $this->originalPaths['installed']);
        $this->assertStringStartsWith(storage_path('app/theme-backups'), (string) $this->originalPaths['backups']);
        $this->assertStringStartsWith(storage_path('app/theme-staging'), (string) $this->originalPaths['staging']);
        $this->assertStringStartsWith(public_path('themes'), (string) $this->originalPaths['public']);
        $this->assertStringNotContainsString(public_path(), (string) $this->originalPaths['installed']);
        $this->assertStringNotContainsString(public_path(), (string) $this->originalPaths['backups']);
    }

    private function userWithPermissions(array $permissions): User
    {
        $role = Role::query()->create([
            'name' => 'Theme Test '.uniqid(),
            'slug' => 'theme-test-'.uniqid(),
        ]);

        $role->permissions()->attach(
            Permission::query()->whereIn('name', $permissions)->pluck('id')->all()
        );

        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user->refresh();
    }

    private function installTheme(string $slug, $admin): void
    {
        $this->actingAs($admin)
            ->post('/admin/appearance/themes', [
                'package' => $this->themeZip($slug),
            ])
            ->assertRedirect(route('admin.themes.index'));
    }
}
