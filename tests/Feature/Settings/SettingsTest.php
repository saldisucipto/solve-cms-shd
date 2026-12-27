<?php

namespace Tests\Feature\Settings;

use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
        $this->seed(SettingsSeeder::class);
    }

    public function test_administrator_can_view_settings(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('General')
            ->assertSee('SEO defaults');
    }

    public function test_editor_cannot_view_settings(): void
    {
        $this->actingAs($this->editor())
            ->get('/admin/settings')
            ->assertForbidden();
    }

    public function test_settings_can_be_updated(): void
    {
        $response = $this->actingAs($this->administrator())->put('/admin/settings', $this->payload([
            'site_name' => 'My Website',
            'site_description' => 'A custom description',
            'site_url' => 'https://example.com',
            'active_theme' => 'default',
            'seo_title' => 'My SEO Title',
            'seo_description' => 'My SEO Description',
        ]));

        $response->assertRedirect('/admin/settings');
        $response->assertSessionHas('status', 'Settings updated.');

        $settings = app(SettingsService::class);

        $this->assertSame('My Website', $settings->get('site_name'));
        $this->assertSame('A custom description', $settings->get('site_description'));
        $this->assertSame('https://example.com', $settings->get('site_url'));
        $this->assertSame('My SEO Title', $settings->get('seo_title'));
        $this->assertDatabaseHas('settings', ['key' => 'site_name', 'value' => 'My Website']);
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->administrator())->put('/admin/settings', $this->payload([
            'site_name' => '',
            'site_url' => 'not-a-url',
            'active_theme' => '',
        ]))->assertSessionHasErrors(['site_name', 'site_url', 'active_theme']);
    }

    public function test_settings_service_falls_back_to_defaults(): void
    {
        Setting::query()->delete();

        $settings = app(SettingsService::class);

        $this->assertSame(config('app.name'), $settings->get('site_name'));
        $this->assertSame(config('cms.theme'), $settings->get('active_theme'));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'site_name' => 'Solve CMS SHD',
            'site_description' => '',
            'site_url' => 'http://localhost',
            'active_theme' => 'default',
            'site_logo' => '',
            'site_favicon' => '',
            'seo_title' => '',
            'seo_description' => '',
        ], $overrides);
    }
}
