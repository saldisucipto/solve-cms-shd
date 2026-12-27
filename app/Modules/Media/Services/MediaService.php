<?php

namespace App\Modules\Media\Services;

use App\Modules\Content\Models\Post;
use App\Modules\Media\Models\Media;
use App\Modules\Settings\Models\Setting;
use App\Modules\Users\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MediaService
{
    public function upload(UploadedFile $file, User $user, ?string $altText = null): Media
    {
        $path = $file->store('media', 'public');

        if ($path === false) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file could not be stored.',
            ]);
        }

        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        return Media::query()->create([
            'user_id' => $user->id,
            'name' => $name !== '' ? $name : 'Untitled',
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'disk' => 'public',
            'path' => $path,
            'size' => (int) ($file->getSize() ?: 0),
            'alt_text' => $altText ?: null,
        ]);
    }

    public function updateMeta(Media $media, array $data): Media
    {
        $media->update([
            'name' => $data['name'],
            'title' => ($data['title'] ?? null) ?: null,
            'alt_text' => ($data['alt_text'] ?? null) ?: null,
            'caption' => ($data['caption'] ?? null) ?: null,
            'description' => ($data['description'] ?? null) ?: null,
        ]);

        return $media->refresh();
    }

    public function delete(Media $media): void
    {
        if ($media->disk !== 'public') {
            throw ValidationException::withMessages([
                'media' => 'Only media stored on the public disk can be deleted.',
            ]);
        }

        $inUse = Post::query()->where('featured_image', $media->path)->exists()
            || Setting::query()->whereIn('value', [$media->path, $media->url()])->exists();

        if ($inUse) {
            throw ValidationException::withMessages([
                'media' => 'This file is in use. Remove it from posts or settings first.',
            ]);
        }

        try {
            Storage::disk($media->disk)->delete($media->path);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'media' => 'The stored file could not be deleted.',
            ]);
        }

        $media->delete();
    }
}
