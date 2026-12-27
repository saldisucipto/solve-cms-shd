<?php

namespace Tests\Feature\Frontend;

use App\Modules\Content\Models\Post;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithContent;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use InteractsWithContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
    }

    public function test_category_page_lists_only_its_published_posts(): void
    {
        $guides = Category::query()->create([
            'name' => 'Guides',
            'slug' => 'guides',
            'description' => 'Helpful guides',
        ]);
        $news = Category::query()->create(['name' => 'News', 'slug' => 'news']);

        $this->createPost(['title' => 'Guide Post', 'slug' => 'guide-post', 'category_id' => $guides->id]);
        $this->createPost(['title' => 'Other Post', 'slug' => 'other-post', 'category_id' => $news->id]);
        $this->createPost([
            'title' => 'Draft Guide',
            'slug' => 'draft-guide',
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
            'category_id' => $guides->id,
        ]);

        $this->get('/category/guides')
            ->assertOk()
            ->assertSee('Guides')
            ->assertSee('Helpful guides')
            ->assertSee('Guide Post')
            ->assertDontSee('Other Post')
            ->assertDontSee('Draft Guide')
            ->assertSee('<title>Guides — '.config('app.name').'</title>', false);
    }

    public function test_unknown_category_returns_not_found(): void
    {
        $this->get('/category/missing')->assertNotFound();
    }
}
