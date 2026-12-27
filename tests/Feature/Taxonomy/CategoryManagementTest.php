<?php

namespace Tests\Feature\Taxonomy;

use App\Modules\Content\Models\Post;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_editor_can_create_a_category_with_generated_slug(): void
    {
        $this->actingAs($this->editor())->post('/admin/categories', [
            'name' => 'Tech News',
            'slug' => '',
            'description' => 'Technology news',
        ])->assertRedirect('/admin/categories');

        $category = Category::query()->where('name', 'Tech News')->firstOrFail();

        $this->assertSame('tech-news', $category->slug);
        $this->assertSame('Technology news', $category->description);
    }

    public function test_duplicate_category_names_receive_unique_slugs(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/categories', ['name' => 'Guides', 'slug' => '']);
        $this->actingAs($editor)->post('/admin/categories', ['name' => 'Guides', 'slug' => '']);

        $this->assertSame(['guides', 'guides-2'], Category::query()->orderBy('id')->pluck('slug')->all());
    }

    public function test_category_can_be_updated(): void
    {
        $category = Category::query()->create(['name' => 'Old', 'slug' => 'old']);

        $this->actingAs($this->editor())->put('/admin/categories/'.$category->id, [
            'name' => 'Renamed',
            'slug' => '',
            'description' => 'Updated',
        ])->assertRedirect('/admin/categories');

        $category->refresh();

        $this->assertSame('Renamed', $category->name);
        $this->assertSame('old', $category->slug);
    }

    public function test_deleting_a_category_leaves_posts_uncategorised(): void
    {
        $category = Category::query()->create(['name' => 'Temporary', 'slug' => 'temporary']);
        $post = Post::query()->create([
            'user_id' => $this->editor()->id,
            'category_id' => $category->id,
            'title' => 'Categorised Post',
            'slug' => 'categorised-post',
            'status' => Post::STATUS_DRAFT,
        ]);

        $this->actingAs($this->editor())
            ->delete('/admin/categories/'.$category->id)
            ->assertRedirect('/admin/categories');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertNull($post->refresh()->category_id);
    }

    public function test_author_can_view_but_not_manage_categories(): void
    {
        $author = $this->author();

        $this->actingAs($author)->get('/admin/categories')->assertOk();
        $this->actingAs($author)->post('/admin/categories', ['name' => 'Nope', 'slug' => ''])->assertForbidden();
    }

    public function test_category_name_is_required(): void
    {
        $this->actingAs($this->editor())
            ->post('/admin/categories', ['name' => '', 'slug' => ''])
            ->assertSessionHasErrors('name');
    }
}
