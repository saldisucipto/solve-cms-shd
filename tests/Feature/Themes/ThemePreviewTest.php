<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Services\Theme\ThemeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemePreviewTest extends TestCase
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

    public function test_signed_preview_renders_the_selected_theme_without_activating_it(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'corporate']);

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee('corporate home v1.0.0');

        $this->assertSame('default', app(SettingsService::class)->get('active_theme'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Latest posts')
            ->assertDontSee('corporate home');

        $this->assertSame('default', app(ThemeResolver::class)->current());
    }

    public function test_preview_requires_authentication(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'corporate']);

        auth()->logout();

        $this->get($url)->assertRedirect('/admin/login');
    }

    public function test_expired_preview_url_is_rejected(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->subMinute(), ['theme' => 'corporate']);

        $this->actingAs($admin)->get($url)->assertForbidden();
    }

    public function test_preview_requires_the_preview_permission(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'corporate']);

        $this->actingAs($this->editor())->get($url)->assertForbidden();
    }

    public function test_tampered_preview_url_is_rejected(): void
    {
        $admin = $this->superAdmin();
        $this->installTheme('corporate', $admin);

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'corporate']);

        $this->actingAs($admin)->get($url.'tampered')->assertForbidden();
    }

    public function test_preview_returns_not_found_for_an_unknown_theme(): void
    {
        $admin = $this->superAdmin();

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'missing-theme']);

        $this->actingAs($admin)->get($url)->assertNotFound();
    }

    private function installTheme(string $slug, $admin): void
    {
        $this->actingAs($admin)
            ->post('/admin/appearance/themes', [
                'package' => $this->themeZip($slug, ['name' => ucfirst($slug)]),
            ])
            ->assertRedirect(route('admin.themes.index'));
    }
}
