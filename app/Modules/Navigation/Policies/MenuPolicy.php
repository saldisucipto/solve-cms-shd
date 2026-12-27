<?php

namespace App\Modules\Navigation\Policies;

use App\Modules\Navigation\Models\Menu;
use App\Modules\Users\Models\User;

class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('navigation.view');
    }

    public function view(User $user, Menu $menu): bool
    {
        return $user->hasPermission('navigation.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('navigation.manage');
    }

    public function update(User $user, Menu $menu): bool
    {
        return $user->hasPermission('navigation.manage');
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $user->hasPermission('navigation.manage');
    }
}
