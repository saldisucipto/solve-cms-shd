<?php

namespace Tests\Feature\Frontend;

use App\Modules\Content\Models\Post;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithContent;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use InteractsWithContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
    }

    public function test_homepage_renders_site_information_and_latest_posts(): void
    {
        app(SettingsService::class)->setMany([
            'site_name' => 'Solve Site',
            'site_description' => 'A testing site',
        ]);

        $this->createPost(['title' => 'Visible Post', 'slug' => 'visible-post']);
        $this->createPost([
            'title' => 'Draft Post',
            'slug' => 'draft-post',
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
        ]);
        $this->createPost([
            'title' => 'Future Post',
            'slug' => 'future-post',
            'status' => Post::STATUS_SCHEDULED,
            'published_at' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Solve Site')
            ->assertSee('A testing site')
            ->assertSee('Visible Post')
            ->assertDontSee('Draft Post')
            ->assertDontSee('Future Post');
    }

    public function test_homepage_shows_an_empty_state_without_posts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('No posts published yet.');
    }
}
