<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeSchemaIntegrationTest extends TestCase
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

    public function test_customization_tables_exist_with_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('theme_configurations', [
            'id', 'theme_slug', 'published_settings', 'draft_settings', 'schema_version', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('theme_homepage_sections', [
            'id', 'theme_slug', 'section_key', 'section_type',
            'published_content', 'draft_content',
            'published_enabled', 'draft_enabled',
            'published_order', 'draft_order',
            'created_at', 'updated_at',
        ]));
    }

    public function test_theme_configuration_model_casts_json_and_enforces_unique_slug(): void
    {
        $configuration = ThemeConfiguration::query()->create([
            'theme_slug' => 'default',
            'published_settings' => ['branding' => ['site_title' => 'Published']],
            'draft_settings' => ['branding' => ['site_title' => 'Draft']],
            'schema_version' => '1.0',
        ]);

        $configuration->refresh();

        $this->assertSame('Published', $configuration->published_settings['branding']['site_title']);
        $this->assertSame('Draft', $configuration->draft_settings['branding']['site_title']);

        $this->expectException(QueryException::class);

        ThemeConfiguration::query()->create(['theme_slug' => 'default']);
    }

    public function test_homepage_section_model_casts_values_and_enforces_unique_key_per_theme(): void
    {
        $section = ThemeHomepageSection::query()->create([
            'theme_slug' => 'default',
            'section_key' => 'hero',
            'section_type' => 'hero',
            'published_content' => ['heading' => 'Live'],
            'draft_content' => ['heading' => 'Draft'],
            'published_enabled' => true,
            'draft_enabled' => false,
            'published_order' => 1,
            'draft_order' => 2,
        ]);

        $section->refresh();

        $this->assertSame(['heading' => 'Live'], $section->published_content);
        $this->assertTrue($section->published_enabled);
        $this->assertFalse($section->draft_enabled);
        $this->assertSame(2, $section->draft_order);

        $this->expectException(QueryException::class);

        ThemeHomepageSection::query()->create([
            'theme_slug' => 'default',
            'section_key' => 'hero',
            'section_type' => 'hero',
        ]);
    }

    public function test_installation_rejects_a_package_with_an_invalid_schema(): void
    {
        $package = $this->themeZip('broken-schema', [
            'settings' => 'config/settings.json',
            'homepage_sections' => 'config/homepage-sections.json',
        ], [
            'config/settings.json' => json_encode([
                'schema_version' => '1.0',
                'groups' => [
                    'branding' => ['fields' => ['title' => ['type' => 'unknown_type']]],
                ],
            ]),
            'config/homepage-sections.json' => json_encode(['schema_version' => '1.0', 'sections' => []]),
        ]);

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', ['package' => $package])
            ->assertSessionHasErrors('package');

        $this->assertDirectoryDoesNotExist($this->root.'/themes/broken-schema');
    }

    public function test_activation_rejects_a_theme_with_an_invalid_schema(): void
    {
        $path = $this->createTheme($this->root.'/themes', 'bad-schema', [
            'settings' => 'config/settings.json',
            'homepage_sections' => 'config/homepage-sections.json',
        ]);

        mkdir($path.'/config', 0755, true);
        file_put_contents($path.'/config/settings.json', json_encode([
            'schema_version' => '1.0',
            'groups' => [
                'branding' => ['fields' => ['title' => ['type' => 'select']]],
            ],
        ]));
        file_put_contents($path.'/config/homepage-sections.json', json_encode(['schema_version' => '1.0', 'sections' => []]));

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes/bad-schema/activate')
            ->assertSessionHasErrors('theme');

        $this->assertSame('default', app(SettingsService::class)->get('active_theme'));
    }

    public function test_theme_package_with_valid_custom_schema_installs(): void
    {
        $package = $this->themeZip('custom-schema', [
            'settings' => 'config/settings.json',
            'homepage_sections' => 'config/homepage-sections.json',
        ], [
            'config/settings.json' => json_encode([
                'schema_version' => '1.0',
                'groups' => [
                    'branding' => ['fields' => ['title' => ['type' => 'text', 'default' => 'Custom']]],
                ],
            ]),
            'config/homepage-sections.json' => json_encode([
                'schema_version' => '1.0',
                'sections' => [
                    ['key' => 'hero', 'type' => 'hero', 'fields' => ['heading' => ['type' => 'text', 'default' => 'Hi']]],
                ],
            ]),
        ]);

        $this->actingAs($this->superAdmin())
            ->post('/admin/appearance/themes', ['package' => $package])
            ->assertRedirect(route('admin.themes.index'));

        $this->assertFileExists($this->root.'/themes/custom-schema/config/settings.json');
    }
}
