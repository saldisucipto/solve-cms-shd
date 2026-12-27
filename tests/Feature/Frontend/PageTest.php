<?php

namespace Tests\Feature\Frontend;

use App\Modules\Content\Models\Page;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithContent;
use Tests\TestCase;

class PageTest extends TestCase
{
    use InteractsWithContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
    }

    public function test_published_page_renders_on_the_dynamic_route(): void
    {
        $this->createPage([
            'title' => 'About Us',
            'slug' => 'about-us',
            'content' => 'We build things.',
            'meta_title' => 'About',
            'meta_description' => 'About this site',
        ]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('About Us')
            ->assertSee('We build things.')
            ->assertSee('<title>About — '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="About this site">', false)
            ->assertSee('<link rel="canonical" href="'.url('/about-us').'">', false);
    }

    public function test_draft_page_returns_not_found(): void
    {
        $this->createPage([
            'title' => 'Secret Page',
            'slug' => 'secret-page',
            'status' => Page::STATUS_DRAFT,
        ]);

        $this->get('/secret-page')->assertNotFound();
    }

    public function test_multi_segment_paths_are_not_treated_as_pages(): void
    {
        $this->get('/about/team')->assertNotFound();
    }

    public function test_special_routes_take_precedence_over_dynamic_pages(): void
    {
        $this->createPage(['title' => 'Blog Page', 'slug' => 'blog']);
        $this->createPost(['title' => 'Blog Post List', 'slug' => 'list-post']);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Blog Post List')
            ->assertDontSee('Blog Page');
    }
}
