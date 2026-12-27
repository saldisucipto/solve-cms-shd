<?php

namespace Tests\Feature\Themes;

use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Manifest\ThemeManifestLoader;
use App\Modules\Themes\Schema\FieldRegistry;
use App\Modules\Themes\Schema\ThemeSchema;
use App\Modules\Themes\Schema\ThemeSchemaException;
use App\Modules\Themes\Schema\ThemeSchemaLoader;
use App\Modules\Themes\Services\ThemeRegistry;
use Illuminate\Validation\ValidationException;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeSchemaTest extends TestCase
{
    use InteractsWithThemes;

    public function test_default_theme_schema_loads_with_all_field_types_and_sections(): void
    {
        $registry = new ThemeRegistry(
            new ThemeManifestLoader('1.1', '1.0.0', '8.3.0'),
            ['installed' => $this->tempThemeDirectory(), 'bundled' => resource_path('views/themes')],
        );

        $manifest = $registry->find('default');
        $this->assertNotNull($manifest);

        $schema = app(ThemeSchemaLoader::class)->load($manifest);

        $this->assertSame('1.0', $schema->version());
        $this->assertSame(['branding', 'colors', 'layout', 'contact', 'social'], array_keys($schema->settings->groups()));

        $types = [];

        foreach ($schema->settings->fields() as $field) {
            $types[$field['type']] = true;

            foreach ($field['fields'] ?? [] as $itemField) {
                $types[$itemField['type']] = true;
            }
        }

        foreach ($schema->sections->sections() as $section) {
            foreach ($section['fields'] as $field) {
                $types[$field['type']] = true;

                foreach ($field['fields'] ?? [] as $itemField) {
                    $types[$itemField['type']] = true;
                }
            }
        }

        $this->assertEqualsCanonicalizing(FieldRegistry::TYPES, array_keys($types));

        $this->assertSame([
            'hero', 'about', 'services', 'features', 'statistics',
            'testimonials', 'portfolio', 'faq', 'cta', 'contact',
        ], array_keys($schema->sections->sections()));

        $this->assertSame('#111111', $schema->settings->defaults()['colors']['primary']);
        $this->assertSame([], $schema->settings->defaults()['social']['links']);

        $sectionDefaults = $schema->sections->defaults();
        $this->assertTrue($sectionDefaults['hero']['enabled']);
        $this->assertSame(0, $sectionDefaults['hero']['order']);
        $this->assertFalse($sectionDefaults['faq']['enabled']);
        $this->assertSame('Build something great', $sectionDefaults['hero']['content']['heading']);
    }

    public function test_settings_validation_merges_defaults_and_normalizes_values(): void
    {
        $schema = $this->defaultSchema();

        $values = $schema->settings->validate([
            'branding' => [
                'site_title' => 'My Website',
                'tagline' => 'A tagline',
                'logo' => 'media/logo.png',
            ],
            'colors' => ['primary' => '#ABCDEF'],
            'layout' => [
                'container_width' => 'wide',
                'show_sidebar' => '1',
                'posts_per_page' => '12',
            ],
            'contact' => [
                'email' => 'ops@example.com',
                'contact_url' => '/contact-us',
            ],
            'social' => [
                'links' => [
                    ['label' => 'X', 'url' => 'https://x.com/solve', 'icon' => 'x'],
                ],
            ],
            'unknown_group' => ['ignored' => true],
        ]);

        $this->assertSame('My Website', $values['branding']['site_title']);
        $this->assertSame('media/logo.png', $values['branding']['logo']);
        $this->assertSame('#abcdef', $values['colors']['primary']);
        $this->assertSame('#4f46e5', $values['colors']['accent']);
        $this->assertTrue($values['layout']['show_sidebar']);
        $this->assertSame(12, $values['layout']['posts_per_page']);
        $this->assertSame('ops@example.com', $values['contact']['email']);
        $this->assertSame('/contact-us', $values['contact']['contact_url']);
        $this->assertSame('X', $values['social']['links'][0]['label']);
        $this->assertSame('x', $values['social']['links'][0]['icon']);
        $this->assertArrayNotHasKey('unknown_group', $values);
    }

    public function test_invalid_settings_report_field_level_errors(): void
    {
        $schema = $this->defaultSchema();

        try {
            $schema->settings->validate([
                'branding' => ['site_title' => str_repeat('a', 121)],
                'colors' => ['primary' => 'red'],
                'layout' => ['container_width' => 'huge', 'posts_per_page' => 99],
                'contact' => ['email' => 'not-an-email', 'contact_url' => 'javascript:alert(1)'],
                'social' => ['links' => [['label' => '', 'url' => 'ftp://example.com']]],
            ]);
            $this->fail('Expected validation exception.');
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            $this->assertArrayHasKey('settings.branding.site_title', $errors);
            $this->assertArrayHasKey('settings.colors.primary', $errors);
            $this->assertArrayHasKey('settings.layout.container_width', $errors);
            $this->assertArrayHasKey('settings.layout.posts_per_page', $errors);
            $this->assertArrayHasKey('settings.contact.email', $errors);
            $this->assertArrayHasKey('settings.contact.contact_url', $errors);
            $this->assertArrayHasKey('settings.social.links.0.label', $errors);
            $this->assertArrayHasKey('settings.social.links.0.url', $errors);
        }
    }

    public function test_sections_validation_merges_defaults_and_applies_overrides(): void
    {
        $schema = $this->defaultSchema();

        $sections = $schema->sections->validate([
            'hero' => [
                'enabled' => 'false',
                'order' => '5',
                'content' => ['heading' => 'Custom heading'],
            ],
            'services' => [
                'content' => [
                    'items' => [
                        ['title' => 'Design', 'description' => 'Design work'],
                    ],
                ],
            ],
            'unknown-section' => ['enabled' => true],
        ]);

        $this->assertFalse($sections['hero']['enabled']);
        $this->assertSame(5, $sections['hero']['order']);
        $this->assertSame('hero', $sections['hero']['section_type']);
        $this->assertSame('Custom heading', $sections['hero']['content']['heading']);
        $this->assertSame('Read the blog', $sections['hero']['content']['primary_label']);
        $this->assertSame('Design', $sections['services']['content']['items'][0]['title']);
        $this->assertArrayNotHasKey('unknown-section', $sections);
        $this->assertTrue($sections['about']['enabled']);
        $this->assertSame(1, $sections['about']['order']);
    }

    public function test_invalid_sections_report_field_level_errors(): void
    {
        $schema = $this->defaultSchema();

        try {
            $schema->sections->validate([
                'hero' => [
                    'enabled' => 'maybe',
                    'order' => -2,
                    'content' => ['heading' => ''],
                ],
                'services' => [
                    'content' => [
                        'items' => [
                            ['title' => '', 'description' => 'Missing title'],
                        ],
                    ],
                ],
            ]);
            $this->fail('Expected validation exception.');
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            $this->assertArrayHasKey('sections.hero.enabled', $errors);
            $this->assertArrayHasKey('sections.hero.order', $errors);
            $this->assertArrayHasKey('sections.hero.content.heading', $errors);
            $this->assertArrayHasKey('sections.services.content.items.0.title', $errors);
        }
    }

    public function test_schema_compatibility_is_major_version_based(): void
    {
        $schema = $this->defaultSchema();

        $this->assertTrue($schema->isCompatibleWith(null));
        $this->assertTrue($schema->isCompatibleWith(''));
        $this->assertTrue($schema->isCompatibleWith('1.0'));
        $this->assertTrue($schema->isCompatibleWith('1.4'));
        $this->assertTrue($schema->isCompatibleWith('1.0/1.0'));
        $this->assertFalse($schema->isCompatibleWith('2.0'));
        $this->assertFalse($schema->isCompatibleWith('1'));
        $this->assertFalse($schema->isCompatibleWith('legacy'));
        $this->assertSame(1, $schema->majorVersion());
    }

    public function test_unsupported_schema_versions_are_rejected(): void
    {
        foreach (['settings', 'sections'] as $target) {
            $settings = $target === 'settings'
                ? ['schema_version' => '2.0', 'groups' => []]
                : ['schema_version' => '1.0', 'groups' => []];
            $sections = $target === 'sections'
                ? ['schema_version' => '2.0', 'sections' => []]
                : ['schema_version' => '1.0', 'sections' => []];

            try {
                $this->schemaFor($settings, $sections);
                $this->fail('Expected unsupported schema version to fail: '.$target);
            } catch (ThemeSchemaException $exception) {
                $this->assertStringContainsString('not supported', $exception->getMessage());
            }
        }
    }

    public function test_missing_declared_schema_file_is_rejected(): void
    {
        $settings = ['schema_version' => '1.0', 'groups' => []];
        $sections = ['schema_version' => '1.0', 'sections' => []];

        $manifest = $this->schemaManifest($settings, $sections);
        unlink($manifest->filePath('config/settings.json'));

        $this->expectException(ThemeSchemaException::class);
        $this->expectExceptionMessage('schema file is missing');

        $this->loadSchema($manifest);
    }

    public function test_invalid_field_definition_in_schema_is_rejected(): void
    {
        $settings = [
            'schema_version' => '1.0',
            'groups' => [
                'branding' => [
                    'fields' => [
                        'title' => ['type' => 'rich_text'],
                    ],
                ],
            ],
        ];
        $sections = ['schema_version' => '1.0', 'sections' => []];

        $this->expectException(ThemeSchemaException::class);
        $this->expectExceptionMessage('Unsupported field type');

        $this->loadSchema($this->schemaManifest($settings, $sections));
    }

    public function test_duplicate_section_keys_are_rejected(): void
    {
        $settings = ['schema_version' => '1.0', 'groups' => []];
        $sections = [
            'schema_version' => '1.0',
            'sections' => [
                ['key' => 'hero', 'type' => 'hero', 'fields' => []],
                ['key' => 'hero', 'type' => 'hero', 'fields' => []],
            ],
        ];

        $this->expectException(ThemeSchemaException::class);
        $this->expectExceptionMessage('Duplicate homepage section key');

        $this->loadSchema($this->schemaManifest($settings, $sections));
    }

    public function test_invalid_schema_json_is_rejected(): void
    {
        $manifest = $this->schemaManifest('{broken', ['schema_version' => '1.0', 'sections' => []]);

        $this->expectException(ThemeSchemaException::class);
        $this->expectExceptionMessage('invalid JSON');

        $this->loadSchema($manifest);
    }

    private function defaultSchema(): ThemeSchema
    {
        $manifest = (new ThemeRegistry(
            new ThemeManifestLoader('1.1', '1.0.0', '8.3.0'),
            ['installed' => $this->tempThemeDirectory(), 'bundled' => resource_path('views/themes')],
        ))->find('default');

        return $this->loadSchema($manifest);
    }

    private function schemaFor(array $settings, array $sections): ThemeSchema
    {
        return $this->loadSchema($this->schemaManifest($settings, $sections));
    }

    private function schemaManifest(mixed $settings, mixed $sections): ThemeManifest
    {
        $root = $this->tempThemeDirectory();
        $path = $this->createTheme($root, 'schema-theme', [
            'settings' => 'config/settings.json',
            'homepage_sections' => 'config/homepage-sections.json',
        ]);

        mkdir($path.'/config', 0755, true);
        file_put_contents($path.'/config/settings.json', is_string($settings) ? $settings : json_encode($settings));
        file_put_contents($path.'/config/homepage-sections.json', is_string($sections) ? $sections : json_encode($sections));

        return (new ThemeManifestLoader('1.1', '1.0.0', '8.3.0'))->load($path, 'schema-theme');
    }

    private function loadSchema(ThemeManifest $manifest): ThemeSchema
    {
        return (new ThemeSchemaLoader(new FieldRegistry, '1.0'))->load($manifest);
    }
}
