<?php

namespace Tests\Feature\Content;

use App\Modules\Content\Models\Post;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class PostManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/posts')->assertRedirect('/admin/login');
    }

    public function test_editor_can_create_a_published_post_with_category_and_tags(): void
    {
        $editor = $this->editor();
        $category = Category::query()->create(['name' => 'News', 'slug' => 'news']);
        $tag = Tag::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);

        $response = $this->actingAs($editor)->post('/admin/posts', $this->payload([
            'title' => 'Hello World',
            'category_id' => $category->id,
            'tag_ids' => [$tag->id],
            'status' => 'published',
        ]));

        $post = Post::query()->where('title', 'Hello World')->firstOrFail();

        $response->assertRedirect(route('admin.posts.edit', $post));

        $this->assertSame('hello-world', $post->slug);
        $this->assertSame(Post::STATUS_PUBLISHED, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertSame($editor->id, $post->user_id);
        $this->assertSame($category->id, $post->category_id);
        $this->assertTrue($post->tags()->whereKey($tag->id)->exists());
    }

    public function test_duplicate_titles_receive_unique_slugs(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/posts', $this->payload(['title' => 'Same Title']));
        $this->actingAs($editor)->post('/admin/posts', $this->payload(['title' => 'Same Title']));

        $this->assertSame(
            ['same-title', 'same-title-2'],
            Post::query()->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_scheduled_post_requires_a_publish_date(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/posts', $this->payload([
            'status' => 'scheduled',
            'published_at' => '',
        ]))->assertSessionHasErrors('published_at');

        $this->actingAs($editor)->post('/admin/posts', $this->payload([
            'title' => 'Scheduled Post',
            'status' => 'scheduled',
            'published_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();

        $post = Post::query()->where('title', 'Scheduled Post')->firstOrFail();

        $this->assertSame(Post::STATUS_SCHEDULED, $post->status);
        $this->assertTrue($post->published_at->isFuture());
    }

    public function test_draft_post_clears_the_publish_date(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/posts', $this->payload([
            'title' => 'Draft Post',
            'status' => 'draft',
            'published_at' => now()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();

        $post = Post::query()->where('title', 'Draft Post')->firstOrFail();

        $this->assertSame(Post::STATUS_DRAFT, $post->status);
        $this->assertNull($post->published_at);
    }

    public function test_author_cannot_publish_a_post(): void
    {
        $author = $this->author();

        $this->actingAs($author)->post('/admin/posts', $this->payload([
            'title' => 'Author Publish Attempt',
            'status' => 'published',
        ]))->assertForbidden();

        $this->assertDatabaseMissing('posts', ['title' => 'Author Publish Attempt']);
    }

    public function test_author_can_create_and_update_own_draft(): void
    {
        $author = $this->author();

        $this->actingAs($author)->post('/admin/posts', $this->payload([
            'title' => 'Author Draft',
            'status' => 'draft',
        ]))->assertSessionHasNoErrors();

        $post = Post::query()->where('title', 'Author Draft')->firstOrFail();

        $this->assertSame($author->id, $post->user_id);

        $this->actingAs($author)->put('/admin/posts/'.$post->id, $this->payload([
            'title' => 'Author Draft Updated',
            'status' => 'draft',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Author Draft Updated', $post->refresh()->title);
    }

    public function test_author_cannot_edit_another_users_post(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->author())->get('/admin/posts/'.$post->id.'/edit')->assertForbidden();
        $this->actingAs($this->author())->put('/admin/posts/'.$post->id, $this->payload())->assertForbidden();
    }

    public function test_author_cannot_edit_own_published_post(): void
    {
        $author = $this->author();
        $post = $this->makePost([
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now(),
        ], $author);

        $this->actingAs($author)->get('/admin/posts/'.$post->id.'/edit')->assertForbidden();
    }

    public function test_editor_can_update_and_delete_any_post(): void
    {
        $post = $this->makePost(['title' => 'Original']);

        $this->actingAs($this->editor())->put('/admin/posts/'.$post->id, $this->payload([
            'title' => 'Edited Post',
            'status' => 'published',
        ]))->assertSessionHasNoErrors();

        $post->refresh();

        $this->assertSame('Edited Post', $post->title);
        $this->assertSame(Post::STATUS_PUBLISHED, $post->status);

        $this->actingAs($this->editor())
            ->delete('/admin/posts/'.$post->id)
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_post_creation_validates_input(): void
    {
        $this->actingAs($this->editor())->post('/admin/posts', [
            'title' => '',
            'status' => 'invalid',
            'category_id' => 99999,
        ])->assertSessionHasErrors(['title', 'status', 'category_id']);
    }

    public function test_posts_can_be_searched(): void
    {
        $this->makePost(['title' => 'Alpha Release']);
        $this->makePost(['title' => 'Beta Release']);

        $this->actingAs($this->editor())
            ->get('/admin/posts?search=alpha')
            ->assertOk()
            ->assertSee('Alpha Release')
            ->assertDontSee('Beta Release');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Hello World',
            'slug' => '',
            'excerpt' => 'Short excerpt',
            'content' => 'Post body',
            'category_id' => '',
            'tag_ids' => [],
            'featured_image' => '',
            'status' => 'draft',
            'published_at' => '',
            'meta_title' => '',
            'meta_description' => '',
        ], $overrides);
    }

    private function makePost(array $attributes = [], ?User $author = null): Post
    {
        $author ??= $this->editor();

        return Post::query()->create(array_merge([
            'user_id' => $author->id,
            'title' => 'Existing Post',
            'slug' => 'existing-post-'.Str::lower(Str::random(6)),
            'content' => 'Body',
            'status' => Post::STATUS_DRAFT,
        ], $attributes));
    }
}
