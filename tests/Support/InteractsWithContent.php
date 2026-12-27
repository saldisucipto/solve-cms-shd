<?php

namespace Tests\Support;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Users\Models\User;
use Illuminate\Support\Str;

trait InteractsWithContent
{
    protected function createPost(array $attributes = []): Post
    {
        return Post::query()->create(array_merge([
            'user_id' => User::factory()->create()->id,
            'title' => 'Post '.Str::random(5),
            'slug' => 'post-'.Str::lower(Str::random(6)),
            'excerpt' => 'Post excerpt',
            'content' => 'Post content',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ], $attributes));
    }

    protected function createPage(array $attributes = []): Page
    {
        return Page::query()->create(array_merge([
            'user_id' => User::factory()->create()->id,
            'title' => 'Page '.Str::random(5),
            'slug' => 'page-'.Str::lower(Str::random(6)),
            'content' => 'Page content',
            'status' => Page::STATUS_PUBLISHED,
            'template' => 'default',
        ], $attributes));
    }
}
