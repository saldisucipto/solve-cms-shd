<?php

namespace Tests\Feature\Media;

use App\Modules\Content\Models\Post;
use App\Modules\Media\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class MediaManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->seedAccess();
    }

    public function test_editor_can_upload_an_image(): void
    {
        $response = $this->actingAs($this->editor())->post('/admin/media', [
            'file' => UploadedFile::fake()->image('photo.jpg', 100, 100),
            'alt_text' => 'A sample photo',
        ]);

        $response->assertRedirect('/admin/media');

        $media = Media::query()->firstOrFail();

        $this->assertSame('photo', $media->name);
        $this->assertSame('photo.jpg', $media->file_name);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame('public', $media->disk);
        $this->assertSame('A sample photo', $media->alt_text);
        $this->assertGreaterThan(0, $media->size);
        $this->assertStringStartsWith('media/', $media->path);
        $this->assertNotSame('photo.jpg', $media->path);

        Storage::disk('public')->assertExists($media->path);
    }

    public function test_upload_rejects_unsupported_file_types(): void
    {
        $response = $this->actingAs($this->editor())->post('/admin/media', [
            'file' => UploadedFile::fake()->create('payload.php', 10, 'application/x-httpd-php'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseCount('media', 0);
    }

    public function test_author_can_upload_but_cannot_delete_media(): void
    {
        $author = $this->author();

        $this->actingAs($author)->post('/admin/media', [
            'file' => UploadedFile::fake()->image('draft.png', 50, 50),
        ])->assertSessionHasNoErrors();

        $media = Media::query()->firstOrFail();

        $this->actingAs($author)
            ->delete('/admin/media/'.$media->id)
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $media->id]);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_editor_can_delete_unused_media(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/media', [
            'file' => UploadedFile::fake()->image('unused.jpg', 20, 20),
        ]);

        $media = Media::query()->firstOrFail();

        $this->actingAs($editor)
            ->delete('/admin/media/'.$media->id)
            ->assertRedirect('/admin/media');

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($media->path);
    }

    public function test_media_in_use_cannot_be_deleted(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/media', [
            'file' => UploadedFile::fake()->image('featured.jpg', 20, 20),
        ]);

        $media = Media::query()->firstOrFail();

        Post::query()->create([
            'user_id' => $editor->id,
            'title' => 'Uses Featured Image',
            'slug' => 'uses-featured-image',
            'featured_image' => $media->path,
            'status' => Post::STATUS_DRAFT,
        ]);

        $this->actingAs($editor)
            ->delete('/admin/media/'.$media->id)
            ->assertSessionHasErrors('media');

        $this->assertDatabaseHas('media', ['id' => $media->id]);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_media_metadata_can_be_updated(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/media', [
            'file' => UploadedFile::fake()->image('original.jpg', 20, 20),
        ]);

        $media = Media::query()->firstOrFail();

        $this->actingAs($editor)->put('/admin/media/'.$media->id, [
            'name' => 'Renamed Media',
            'alt_text' => 'Updated alt text',
        ])->assertRedirect('/admin/media');

        $media->refresh();

        $this->assertSame('Renamed Media', $media->name);
        $this->assertSame('Updated alt text', $media->alt_text);
    }

    public function test_media_picker_returns_json_items(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/media', [
            'file' => UploadedFile::fake()->image('picker-photo.jpg', 20, 20),
        ]);

        $this->actingAs($editor)
            ->getJson('/admin/media/picker?search=picker')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'picker-photo')
            ->assertJsonPath('data.0.is_image', true)
            ->assertJsonStructure(['data' => [['id', 'name', 'path', 'url', 'is_image', 'extension']]]);
    }

    public function test_media_index_renders(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->post('/admin/media', [
            'file' => UploadedFile::fake()->image('gallery-shot.jpg', 20, 20),
        ]);

        $this->actingAs($editor)
            ->get('/admin/media')
            ->assertOk()
            ->assertSee('Upload media')
            ->assertSee('gallery-shot');
    }
}
