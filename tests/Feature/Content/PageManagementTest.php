<?php

namespace Tests\Feature\Content;

use App\Modules\Content\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class PageManagementTest extends TestCase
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
        $this->get('/admin/pages')->assertRedirect('/admin/login');
    }

    public function test_editor_can_create_a_page(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post('/admin/pages', [
            'title' => 'About Us',
            'slug' => '',
            'content' => 'About content',
            'status' => 'published',
            'template' => 'full-width',
            'meta_title' => 'About',
            'meta_description' => 'About description',
        ]);

        $page = Page::query()->where('title', 'About Us')->firstOrFail();

        $response->assertRedirect(route('admin.pages.edit', $page));

        $this->assertSame('about-us', $page->slug);
        $this->assertSame('full-width', $page->template);
        $this->assertSame(Page::STATUS_PUBLISHED, $page->status);
        $this->assertSame($editor->id, $page->user_id);
    }

    public function test_duplicate_page_titles_receive_unique_slugs(): void
    {
        $editor = $this->editor();
        $payload = [
            'title' => 'Contact',
            'slug' => '',
            'content' => '',
            'status' => 'draft',
            'template' => 'default',
        ];

        $this->actingAs($editor)->post('/admin/pages', $payload);
        $this->actingAs($editor)->post('/admin/pages', $payload);

        $this->assertSame(['contact', 'contact-2'], Page::query()->orderBy('id')->pluck('slug')->all());
    }

    public function test_editor_can_update_and_delete_a_page(): void
    {
        $page = $this->makePage();
        $originalSlug = $page->slug;

        $this->actingAs($this->editor())->put('/admin/pages/'.$page->id, [
            'title' => 'Updated Page',
            'slug' => '',
            'content' => 'New content',
            'status' => 'published',
            'template' => 'default',
        ])->assertSessionHasNoErrors();

        $page->refresh();

        $this->assertSame('Updated Page', $page->title);
        $this->assertSame($originalSlug, $page->slug);
        $this->assertSame(Page::STATUS_PUBLISHED, $page->status);

        $this->actingAs($this->editor())
            ->delete('/admin/pages/'.$page->id)
            ->assertRedirect('/admin/pages');

        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    public function test_author_cannot_create_pages(): void
    {
        $this->actingAs($this->author())->post('/admin/pages', [
            'title' => 'Forbidden Page',
            'slug' => '',
            'content' => '',
            'status' => 'draft',
        ])->assertForbidden();
    }

    public function test_page_template_must_be_valid(): void
    {
        $this->actingAs($this->editor())->post('/admin/pages', [
            'title' => 'Bad Template',
            'slug' => '',
            'content' => '',
            'status' => 'draft',
            'template' => 'nonexistent',
        ])->assertSessionHasErrors('template');
    }

    public function test_pages_can_be_searched(): void
    {
        $this->makePage(['title' => 'Alpha Page', 'slug' => 'alpha-page']);
        $this->makePage(['title' => 'Beta Page', 'slug' => 'beta-page']);

        $this->actingAs($this->editor())
            ->get('/admin/pages?search=alpha')
            ->assertOk()
            ->assertSee('Alpha Page')
            ->assertDontSee('Beta Page');
    }

    public function test_reserved_page_slugs_are_rejected(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/pages', [
            'title' => 'Blog',
            'slug' => 'blog',
            'content' => '',
            'status' => 'draft',
            'template' => 'default',
        ])->assertSessionHasErrors('slug');

        $this->actingAs($editor)->post('/admin/pages', [
            'title' => 'Category',
            'slug' => '',
            'content' => '',
            'status' => 'draft',
            'template' => 'default',
        ])->assertSessionHasErrors('slug');

        $this->assertDatabaseMissing('pages', ['slug' => 'blog']);
        $this->assertDatabaseMissing('pages', ['slug' => 'category']);
    }

    private function makePage(array $attributes = []): Page
    {
        return Page::query()->create(array_merge([
            'user_id' => $this->editor()->id,
            'title' => 'Existing Page',
            'slug' => 'existing-page-'.Str::lower(Str::random(4)),
            'content' => 'Body',
            'status' => Page::STATUS_DRAFT,
            'template' => 'default',
        ], $attributes));
    }
}
