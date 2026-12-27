<?php

namespace App\Modules\Content\Services;

use App\Core\Support\Slug;
use App\Modules\Content\Models\Post;
use App\Modules\Users\Models\User;
use Illuminate\Support\Carbon;

class PostService
{
    public function create(array $data, User $author): Post
    {
        $post = new Post;
        $post->user_id = $author->id;
        $post->fill($this->attributes($data));
        $post->slug = Slug::unique(($data['slug'] ?? null) ?: $data['title'], 'posts');

        $this->applyStatus($post, $data);

        $post->save();
        $post->tags()->sync($data['tag_ids'] ?? []);

        return $post;
    }

    public function update(Post $post, array $data): Post
    {
        $slugSource = filled($data['slug'] ?? null) ? $data['slug'] : $post->slug;

        $post->fill($this->attributes($data));
        $post->slug = Slug::unique($slugSource, 'posts', $post->getKey());

        $this->applyStatus($post, $data);

        $post->save();
        $post->tags()->sync($data['tag_ids'] ?? []);

        return $post->refresh();
    }

    public function delete(Post $post): void
    {
        $post->delete();
    }

    private function attributes(array $data): array
    {
        return [
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'featured_image' => ($data['featured_image'] ?? null) ?: null,
            'meta_title' => ($data['meta_title'] ?? null) ?: null,
            'meta_description' => ($data['meta_description'] ?? null) ?: null,
        ];
    }

    private function applyStatus(Post $post, array $data): void
    {
        $status = $data['status'];

        $post->status = $status;

        if ($status === Post::STATUS_DRAFT) {
            $post->published_at = null;

            return;
        }

        if ($status === Post::STATUS_SCHEDULED) {
            $post->published_at = Carbon::parse($data['published_at']);

            return;
        }

        $post->published_at = $post->published_at
            ?? (filled($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : now());
    }
}
