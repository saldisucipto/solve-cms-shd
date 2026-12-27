<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use App\Modules\Themes\Services\ThemeManager;
use App\Modules\Themes\Services\ThemeRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemePublishRuntimeTest extends TestCase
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

    public function test_runtime_helpers_use_published_schema_defaults(): void
    {
        $this->createHelperTheme();

        $this->get('/')
            ->assertOk()
            ->assertSee('Default Title')
            ->assertSee('Default Hero')
            ->assertDontSee('Default About')
            ->assertSee('fallback-value');
    }

    public function test_draft_customization_is_isolated_from_public_and_visible_in_preview(): void
    {
        $admin = $this->superAdmin();
        $manifest = $this->createHelperTheme($admin);
        $this->saveDraftCustomization($admin, $manifest);

        $this->get('/')
            ->assertOk()
            ->assertSee('Default Title')
            ->assertSee('Default Hero')
            ->assertDontSee('Draft Title')
            ->assertDontSee('Draft Hero');

        $url = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'helper-theme']);

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Draft Title')
            ->assertSee('Draft About')
            ->assertSee('Draft Hero');

        $this->assertSame('helper-theme', app(SettingsService::class)->get('active_theme'));
        $this->assertNull(ThemeConfiguration::query()->where('theme_slug', 'helper-theme')->firstOrFail()->published_settings);
    }

    public function test_publish_copies_drafts_to_published_and_clears_runtime_cache(): void
    {
        $admin = $this->superAdmin();
        $manifest = $this->createHelperTheme($admin);

        $runtime = app(ThemeRuntime::class);

        $this->get('/')->assertSee('Default Title');
        $this->assertSame('Default Title', $runtime->setting('branding.site_title'));

        $this->saveDraftCustomization($admin, $manifest);

        $this->get('/')->assertSee('Default Title')->assertDontSee('Draft Title');
        $this->assertSame('Default Title', $runtime->setting('branding.site_title'));

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/helper-theme/customize/publish')
            ->assertRedirect(route('admin.themes.customize', 'helper-theme'))
            ->assertSessionHas('status', 'Theme customization published.');

        $configuration = ThemeConfiguration::query()->where('theme_slug', 'helper-theme')->firstOrFail();
        $this->assertSame('Draft Title', $configuration->published_settings['branding']['site_title']);
        $this->assertSame('Draft Title', $configuration->draft_settings['branding']['site_title']);

        $hero = ThemeHomepageSection::query()->where('theme_slug', 'helper-theme')->where('section_key', 'hero')->firstOrFail();
        $this->assertTrue($hero->published_enabled);
        $this->assertSame('Draft Hero', $hero->published_content['heading']);

        $this->assertSame('Draft Title', $runtime->setting('branding.site_title'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Draft Title')
            ->assertSee('Draft About')
            ->assertSee('Draft Hero')
            ->assertDontSee('Default Title');
    }

    public function test_publish_requires_the_publish_permission(): void
    {
        $admin = $this->superAdmin();
        $manifest = $this->createHelperTheme($admin);
        $this->saveDraftCustomization($admin, $manifest);

        $this->actingAs($this->editor())
            ->post('/admin/appearance/themes/helper-theme/customize/publish')
            ->assertForbidden();

        $this->assertNull(ThemeConfiguration::query()->where('theme_slug', 'helper-theme')->firstOrFail()->published_settings);
    }

    public function test_reset_defaults_only_changes_the_draft_until_published(): void
    {
        $admin = $this->superAdmin();
        $manifest = $this->createHelperTheme($admin);
        $this->saveDraftCustomization($admin, $manifest);

        $this->actingAs($admin)->post('/admin/appearance/themes/helper-theme/customize/publish');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/helper-theme/customize/settings/reset')
            ->assertRedirect(route('admin.themes.customize', 'helper-theme'))
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/helper-theme/customize/sections/reset')
            ->assertRedirect(route('admin.themes.customize.sections', 'helper-theme'))
            ->assertSessionHas('status');

        $this->get('/')->assertSee('Draft Title')->assertSee('Draft Hero');

        $preview = URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes(10), ['theme' => 'helper-theme']);

        $this->actingAs($admin)
            ->get($preview)
            ->assertSee('Default Title')
            ->assertSee('Default Hero')
            ->assertDontSee('Draft About');

        $this->actingAs($admin)->post('/admin/appearance/themes/helper-theme/customize/publish');

        $this->get('/')
            ->assertSee('Default Title')
            ->assertSee('Default Hero')
            ->assertDontSee('Draft Title')
            ->assertDontSee('Draft About');
    }

    public function test_publish_rejects_an_invalid_draft_and_preserves_published_values(): void
    {
        $admin = $this->superAdmin();
        $manifest = $this->createHelperTheme($admin);
        $this->saveDraftCustomization($admin, $manifest);
        $this->actingAs($admin)->post('/admin/appearance/themes/helper-theme/customize/publish');

        ThemeConfiguration::query()->where('theme_slug', 'helper-theme')->update([
            'draft_settings' => ['branding' => ['site_title' => str_repeat('x', 300)]],
        ]);

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/helper-theme/customize/publish')
            ->assertSessionHasErrors(['settings.branding.site_title']);

        $configuration = ThemeConfiguration::query()->where('theme_slug', 'helper-theme')->firstOrFail();

        $this->assertSame('Draft Title', $configuration->published_settings['branding']['site_title']);
        $this->get('/')->assertSee('Draft Title');
    }

    private function createHelperTheme($admin = null): ThemeManifest
    {
        $admin ??= $this->superAdmin();

        $home = <<<'BLADE'
@extends('theme::layouts.app')

@section('content')
<h1 data-title>{{ theme_setting('branding.site_title') }}</h1>
<p data-fallback>{{ theme_setting('branding.unknown', 'fallback-value') }}</p>
@foreach (theme_sections() as $section)
<div data-section="{{ $section['key'] }}">{{ $section['content']['heading'] ?? '' }}</div>
@endforeach
@endsection
BLADE;

        $path = $this->createTheme($this->root.'/themes', 'helper-theme', [
            'settings' => 'config/settings.json',
            'homepage_sections' => 'config/homepage-sections.json',
        ], $home);

        mkdir($path.'/config', 0755, true);

        file_put_contents($path.'/config/settings.json', json_encode([
            'schema_version' => '1.0',
            'groups' => [
                'branding' => [
                    'label' => 'Branding',
                    'fields' => [
                        'site_title' => ['type' => 'text', 'label' => 'Site title', 'default' => 'Default Title'],
                    ],
                ],
            ],
        ]));

        file_put_contents($path.'/config/homepage-sections.json', json_encode([
            'schema_version' => '1.0',
            'sections' => [
                [
                    'key' => 'hero',
                    'type' => 'hero',
                    'label' => 'Hero',
                    'enabled_by_default' => true,
                    'fields' => [
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Default Hero'],
                    ],
                ],
                [
                    'key' => 'about',
                    'type' => 'about',
                    'label' => 'About',
                    'enabled_by_default' => false,
                    'fields' => [
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Default About'],
                    ],
                ],
            ],
        ]));

        $this->actingAs($admin)
            ->post('/admin/appearance/themes/helper-theme/activate')
            ->assertRedirect(route('admin.themes.index'));

        return app(ThemeManager::class)->find('helper-theme');
    }

    private function saveDraftCustomization($admin, ThemeManifest $manifest): void
    {
        $this->actingAs($admin)
            ->put('/admin/appearance/themes/helper-theme/customize/settings', [
                'settings' => [
                    'branding' => ['site_title' => 'Draft Title'],
                ],
            ])
            ->assertRedirect(route('admin.themes.customize', 'helper-theme'));

        $this->actingAs($admin)
            ->put('/admin/appearance/themes/helper-theme/customize/sections', [
                'sections' => [
                    'hero' => [
                        'enabled' => '1',
                        'order' => '2',
                        'content' => ['heading' => 'Draft Hero'],
                    ],
                    'about' => [
                        'enabled' => '1',
                        'order' => '1',
                        'content' => ['heading' => 'Draft About'],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.themes.customize.sections', 'helper-theme'));
    }
}
