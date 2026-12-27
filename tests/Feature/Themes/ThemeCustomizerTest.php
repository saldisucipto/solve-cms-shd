<?php

namespace Tests\Feature\Themes;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use App\Modules\Themes\Services\ThemeCustomizer;
use App\Modules\Themes\Services\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;

class ThemeCustomizerTest extends TestCase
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

    public function test_administrator_can_open_theme_settings_and_sections(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->get('/admin/appearance/themes/default/customize')
            ->assertOk()
            ->assertSee('Theme settings')
            ->assertSee('Branding')
            ->assertSee('Colors')
            ->assertSee('Social links')
            ->assertSee('Choose image')
            ->assertSee('data-color-picker', false)
            ->assertSee('data-media-picker', false)
            ->assertSee('Save draft')
            ->assertSee('Publish')
            ->assertSee('Reset defaults');

        $this->actingAs($admin)
            ->get('/admin/appearance/themes/default/customize/sections')
            ->assertOk()
            ->assertSee('Homepage sections')
            ->assertSee('Hero')
            ->assertSee('Enabled')
            ->assertSee('Order')
            ->assertSee('data-repeater', false)
            ->assertSee('data-section-move="up"', false)
            ->assertSee('Add item');
    }

    public function test_editor_cannot_open_or_save_customizer(): void
    {
        $this->actingAs($this->editor())
            ->get('/admin/appearance/themes/default/customize')
            ->assertForbidden();

        $this->actingAs($this->editor())
            ->get('/admin/appearance/themes/default/customize/sections')
            ->assertForbidden();

        $this->actingAs($this->editor())
            ->put('/admin/appearance/themes/default/customize/settings', [
                'settings' => ['branding' => ['site_title' => 'Nope']],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('theme_configurations', ['theme_slug' => 'default']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/appearance/themes/default/customize')->assertRedirect('/admin/login');
    }

    public function test_settings_are_saved_as_a_draft_without_touching_published_settings(): void
    {
        ThemeConfiguration::query()->create([
            'theme_slug' => 'default',
            'published_settings' => ['branding' => ['site_title' => 'Published title']],
            'schema_version' => '1.0',
        ]);

        $response = $this->actingAs($this->administrator())
            ->put('/admin/appearance/themes/default/customize/settings', [
                'settings' => [
                    'branding' => [
                        'site_title' => 'Draft title',
                        'tagline' => 'Draft tagline',
                        'logo' => 'media/logo.png',
                    ],
                    'colors' => ['primary' => '#123456'],
                    'layout' => [
                        'container_width' => 'wide',
                        'show_sidebar' => '1',
                        'posts_per_page' => '5',
                    ],
                    'contact' => [
                        'email' => 'draft@example.com',
                        'contact_url' => '/contact-us',
                    ],
                    'social' => [
                        'links' => [
                            ['label' => 'Site', 'url' => 'https://example.com', 'icon' => 'x'],
                        ],
                    ],
                ],
            ]);

        $response->assertRedirect(route('admin.themes.customize', 'default'));
        $response->assertSessionHas('status', 'Theme settings draft saved.');

        $configuration = ThemeConfiguration::query()->where('theme_slug', 'default')->firstOrFail();

        $this->assertSame('Published title', $configuration->published_settings['branding']['site_title']);
        $this->assertSame('Draft title', $configuration->draft_settings['branding']['site_title']);
        $this->assertSame('#123456', $configuration->draft_settings['colors']['primary']);
        $this->assertSame('#4f46e5', $configuration->draft_settings['colors']['accent']);
        $this->assertSame(5, $configuration->draft_settings['layout']['posts_per_page']);
        $this->assertSame('1.0', $configuration->schema_version);

        $this->actingAs($this->administrator())
            ->get('/admin/appearance/themes/default/customize')
            ->assertOk()
            ->assertSee('Draft title');
    }

    public function test_invalid_settings_are_rejected_with_field_errors(): void
    {
        $this->actingAs($this->administrator())
            ->put('/admin/appearance/themes/default/customize/settings', [
                'settings' => [
                    'branding' => ['site_title' => str_repeat('a', 121)],
                    'colors' => ['primary' => 'not-a-color'],
                    'layout' => ['container_width' => 'gigantic', 'posts_per_page' => 99],
                    'contact' => ['email' => 'not-an-email', 'contact_url' => 'javascript:alert(1)'],
                    'social' => ['links' => [['label' => '', 'url' => 'ftp://example.com']]],
                ],
            ])
            ->assertSessionHasErrors([
                'settings.branding.site_title',
                'settings.colors.primary',
                'settings.layout.container_width',
                'settings.layout.posts_per_page',
                'settings.contact.email',
                'settings.contact.contact_url',
                'settings.social.links.0.label',
                'settings.social.links.0.url',
            ]);

        $this->assertDatabaseMissing('theme_configurations', ['theme_slug' => 'default']);
    }

    public function test_homepage_sections_are_saved_as_a_draft_with_order_and_repeaters(): void
    {
        $response = $this->actingAs($this->administrator())
            ->put('/admin/appearance/themes/default/customize/sections', [
                'sections' => [
                    'hero' => [
                        'enabled' => '0',
                        'order' => '2',
                        'content' => [
                            'heading' => 'Draft hero',
                            'subheading' => 'Draft subheading',
                            'primary_label' => 'Go',
                            'primary_url' => '/blog',
                        ],
                    ],
                    'services' => [
                        'enabled' => '1',
                        'order' => '0',
                        'content' => [
                            'heading' => 'Services',
                            'items' => [
                                ['title' => 'Design', 'description' => 'Design work', 'icon' => ''],
                                ['title' => 'Build', 'description' => 'Build work', 'icon' => ''],
                            ],
                        ],
                    ],
                ],
            ]);

        $response->assertRedirect(route('admin.themes.customize.sections', 'default'));
        $response->assertSessionHas('status', 'Homepage sections draft saved.');

        $this->assertSame(10, ThemeHomepageSection::query()->where('theme_slug', 'default')->count());

        $hero = ThemeHomepageSection::query()->where('theme_slug', 'default')->where('section_key', 'hero')->firstOrFail();

        $this->assertSame('hero', $hero->section_type);
        $this->assertFalse($hero->draft_enabled);
        $this->assertSame(2, $hero->draft_order);
        $this->assertSame('Draft hero', $hero->draft_content['heading']);
        $this->assertNull($hero->published_content);
        $this->assertFalse($hero->published_enabled);
        $this->assertSame(0, $hero->published_order);

        $services = ThemeHomepageSection::query()->where('theme_slug', 'default')->where('section_key', 'services')->firstOrFail();

        $this->assertTrue($services->draft_enabled);
        $this->assertSame(0, $services->draft_order);
        $this->assertCount(2, $services->draft_content['items']);
        $this->assertSame('Design', $services->draft_content['items'][0]['title']);

        $configuration = ThemeConfiguration::query()->where('theme_slug', 'default')->firstOrFail();
        $this->assertSame('1.0', $configuration->schema_version);

        $values = app(ThemeCustomizer::class)->sectionsValues(app(ThemeManager::class)->find('default'));
        $this->assertSame('services', array_key_first($values));
        $this->assertLessThan(array_search('hero', array_keys($values), true), array_search('about', array_keys($values), true));
        $this->assertFalse($values['hero']['enabled']);
        $this->assertSame(2, $values['hero']['order']);
    }

    public function test_existing_published_section_values_are_preserved_when_saving_a_draft(): void
    {
        ThemeHomepageSection::query()->create([
            'theme_slug' => 'default',
            'section_key' => 'hero',
            'section_type' => 'hero',
            'published_content' => ['heading' => 'Published hero'],
            'published_enabled' => true,
            'published_order' => 3,
        ]);

        $this->actingAs($this->administrator())
            ->put('/admin/appearance/themes/default/customize/sections', [
                'sections' => [
                    'hero' => [
                        'enabled' => '0',
                        'order' => '1',
                        'content' => ['heading' => 'Draft hero'],
                    ],
                ],
            ])
            ->assertRedirect();

        $hero = ThemeHomepageSection::query()->where('theme_slug', 'default')->where('section_key', 'hero')->firstOrFail();

        $this->assertSame('Published hero', $hero->published_content['heading']);
        $this->assertTrue($hero->published_enabled);
        $this->assertSame(3, $hero->published_order);
        $this->assertSame('Draft hero', $hero->draft_content['heading']);
        $this->assertFalse($hero->draft_enabled);
        $this->assertSame(1, $hero->draft_order);
    }

    public function test_invalid_sections_are_rejected_with_field_errors(): void
    {
        $this->actingAs($this->administrator())
            ->put('/admin/appearance/themes/default/customize/sections', [
                'sections' => [
                    'hero' => [
                        'enabled' => 'maybe',
                        'order' => -1,
                        'content' => ['heading' => ''],
                    ],
                    'services' => [
                        'content' => [
                            'items' => [
                                ['title' => '', 'description' => 'Missing title'],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'sections.hero.enabled',
                'sections.hero.order',
                'sections.hero.content.heading',
                'sections.services.content.items.0.title',
            ]);

        $this->assertDatabaseMissing('theme_homepage_sections', ['theme_slug' => 'default']);
    }

    public function test_repeater_limits_are_enforced_through_the_customizer(): void
    {
        $links = [];

        for ($i = 1; $i <= 9; $i++) {
            $links[] = ['label' => 'Link '.$i, 'url' => 'https://example.com/'.$i, 'icon' => 'link'];
        }

        $this->actingAs($this->administrator())
            ->put('/admin/appearance/themes/default/customize/settings', [
                'settings' => ['social' => ['links' => $links]],
            ])
            ->assertSessionHasErrors(['settings.social.links']);
    }

    public function test_customizer_handles_a_theme_without_schema_files(): void
    {
        $this->createTheme($this->root.'/themes', 'plain-theme');

        $this->actingAs($this->administrator())
            ->get('/admin/appearance/themes/plain-theme/customize')
            ->assertOk()
            ->assertSee('This theme does not declare theme settings.');

        $this->actingAs($this->administrator())
            ->get('/admin/appearance/themes/plain-theme/customize/sections')
            ->assertOk()
            ->assertSee('This theme does not declare homepage sections.');
    }
}
