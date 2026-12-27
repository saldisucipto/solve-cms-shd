<?php

namespace Tests\Feature\Frontend;

use App\Modules\Content\Models\Post;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithContent;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use InteractsWithContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
    }

    public function test_blog_index_lists_only_published_posts(): void
    {
        $this->createPost(['title' => 'Alpha Post', 'slug' => 'alpha-post']);
        $this->createPost([
            'title' => 'Draft Post',
            'slug' => 'draft-post',
            'status' => Post::STATUS_DRAFT,
            'published_at' => null,
        ]);
        $this->createPost([
            'title' => 'Scheduled Future Post',
            'slug' => 'scheduled-future-post',
            'status' => Post::STATUS_SCHEDULED,
            'published_at' => now()->addHour(),
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Alpha Post')
            ->assertDontSee('Draft Post')
            ->assertDontSee('Scheduled Future Post');
    }

    public function test_blog_index_paginates_published_posts(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->createPost([
                'title' => sprintf('Paged Post %02d', $i),
                'slug' => 'paged-post-'.$i,
                'published_at' => now()->subMinutes($i),
            ]);
        }

        $this->get('/blog')
            ->assertOk()
            ->assertViewHas('posts', fn ($posts): bool => $posts->count() === 10 && $posts->total() === 11);

        $this->get('/blog?page=2')
            ->assertOk()
            ->assertSee('Paged Post 11');
    }

    public function test_post_detail_renders_content_taxonomy_and_seo_metadata(): void
    {
        $category = Category::query()->create(['name' => 'News', 'slug' => 'news']);
        $tag = Tag::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);

        $post = $this->createPost([
            'title' => 'Detail Post',
            'slug' => 'detail-post',
            'excerpt' => 'Short excerpt',
            'content' => "First line\nSecond line",
            'category_id' => $category->id,
            'meta_title' => 'Custom Meta Title',
            'meta_description' => 'Custom meta description',
        ]);
        $post->tags()->attach($tag);

        $this->get('/blog/detail-post')
            ->assertOk()
            ->assertSee('Detail Post')
            ->assertSee('First line')
            ->assertSee('Second line')
            ->assertSee('News')
            ->assertSee('Laravel')
            ->assertSee('<title>Custom Meta Title — '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Custom meta description">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<link rel="canonical" href="'.url('/blog/detail-post').'">', false);
    }

    public function test_post_detail_falls_back_to_post_title_and_excerpt_for_seo(): void
    {
        $this->createPost([
            'title' => 'Plain Post',
            'slug' => 'plain-post',
            'excerpt' => 'Plain excerpt',
        ]);

        $this->get('/blog/plain-post')
            ->assertOk()
            ->assertSee('<title>Plain Post — '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Plain excerpt">', false);
    }

    public function test_unpublished_posts_are_not_visible(): void
    {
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

        $this->get('/blog/draft-post')->assertNotFound();
        $this->get('/blog/future-post')->assertNotFound();
        $this->get('/blog/missing-post')->assertNotFound();
    }

    public function test_due_scheduled_post_becomes_visible(): void
    {
        $this->createPost([
            'title' => 'Due Post',
            'slug' => 'due-post',
            'status' => Post::STATUS_SCHEDULED,
            'published_at' => now()->subMinute(),
        ]);

        $this->get('/blog/due-post')
            ->assertOk()
            ->assertSee('Due Post');
    }
}
