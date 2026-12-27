<?php

namespace App\Modules\Taxonomy\Policies;

use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Users\Models\User;

class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('tags.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('tags.create');
    }

    public function update(User $user, Tag $tag): bool
    {
        return $user->hasPermission('tags.update');
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $user->hasPermission('tags.delete');
    }
}
