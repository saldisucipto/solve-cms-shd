<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Access\Models\Role;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Media\Models\Media;
use App\Modules\Users\Models\User;

class DashboardService
{
    public function metrics(): array
    {
        return [
            'total_users' => User::query()->count(),
            'active_users' => User::query()->where('is_active', true)->count(),
            'inactive_users' => User::query()->where('is_active', false)->count(),
            'role_count' => Role::query()->count(),
            'post_count' => Post::query()->count(),
            'published_post_count' => Post::query()->where('status', Post::STATUS_PUBLISHED)->count(),
            'page_count' => Page::query()->count(),
            'media_count' => Media::query()->count(),
            'recent_users' => User::query()->with('roles')->latest()->limit(5)->get(),
            'recent_posts' => Post::query()->with(['user', 'category'])->latest()->limit(5)->get(),
        ];
    }
}
