<?php

namespace Tests\Feature\Taxonomy;

use App\Modules\Content\Models\Post;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class TagManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_editor_can_create_a_tag_with_generated_slug(): void
    {
        $this->actingAs($this->editor())->post('/admin/tags', [
            'name' => 'Laravel Tips',
            'slug' => '',
        ])->assertRedirect('/admin/tags');

        $tag = Tag::query()->where('name', 'Laravel Tips')->firstOrFail();

        $this->assertSame('laravel-tips', $tag->slug);
    }

    public function test_duplicate_tag_names_receive_unique_slugs(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/tags', ['name' => 'PHP', 'slug' => '']);
        $this->actingAs($editor)->post('/admin/tags', ['name' => 'PHP', 'slug' => '']);

        $this->assertSame(['php', 'php-2'], Tag::query()->orderBy('id')->pluck('slug')->all());
    }

    public function test_tag_can_be_updated(): void
    {
        $tag = Tag::query()->create(['name' => 'Old Tag', 'slug' => 'old-tag']);

        $this->actingAs($this->editor())->put('/admin/tags/'.$tag->id, [
            'name' => 'New Tag',
            'slug' => 'new-tag',
        ])->assertRedirect('/admin/tags');

        $this->assertSame('New Tag', $tag->refresh()->name);
        $this->assertSame('new-tag', $tag->slug);
    }

    public function test_deleting_a_tag_detaches_it_from_posts(): void
    {
        $tag = Tag::query()->create(['name' => 'Removable', 'slug' => 'removable']);
        $post = Post::query()->create([
            'user_id' => $this->editor()->id,
            'title' => 'Tagged Post',
            'slug' => 'tagged-post',
            'status' => Post::STATUS_DRAFT,
        ]);
        $post->tags()->attach($tag);

        $this->actingAs($this->editor())
            ->delete('/admin/tags/'.$tag->id)
            ->assertRedirect('/admin/tags');

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('post_tag', ['tag_id' => $tag->id]);
    }

    public function test_author_can_view_but_not_manage_tags(): void
    {
        $author = $this->author();

        $this->actingAs($author)->get('/admin/tags')->assertOk();
        $this->actingAs($author)->post('/admin/tags', ['name' => 'Nope', 'slug' => ''])->assertForbidden();
    }
}
