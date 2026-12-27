<?php

namespace App\Modules\Content\Policies;

use App\Modules\Content\Models\Post;
use App\Modules\Users\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('posts.view');
    }

    public function view(User $user, Post $post): bool
    {
        return $user->hasPermission('posts.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('posts.create');
    }

    public function update(User $user, Post $post): bool
    {
        if (in_array($post->status, [Post::STATUS_PUBLISHED, Post::STATUS_SCHEDULED], true)
            && ! $user->hasPermission('posts.publish')) {
            return false;
        }

        return $user->hasPermission('posts.update')
            && ($post->user_id === $user->id || $user->hasPermission('posts.publish'));
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->hasPermission('posts.delete')
            && ($post->user_id === $user->id || $user->hasPermission('posts.publish'));
    }

    public function publish(User $user): bool
    {
        return $user->hasPermission('posts.publish');
    }
}
