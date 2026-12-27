<?php

namespace Tests\Support;

use App\Modules\Access\Database\Seeders\AccessSeeder;
use App\Modules\Access\Models\Role;
use App\Modules\Users\Models\User;

trait InteractsWithAccess
{
    protected function seedAccess(): void
    {
        $this->seed(AccessSeeder::class);
    }

    protected function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();

        $user = User::factory()->create($attributes);
        $user->roles()->attach($role);

        return $user->refresh();
    }

    protected function superAdmin(array $attributes = []): User
    {
        return $this->userWithRole(Role::SUPER_ADMIN, $attributes);
    }

    protected function administrator(array $attributes = []): User
    {
        return $this->userWithRole(Role::ADMINISTRATOR, $attributes);
    }

    protected function editor(array $attributes = []): User
    {
        return $this->userWithRole(Role::EDITOR, $attributes);
    }

    protected function author(array $attributes = []): User
    {
        return $this->userWithRole(Role::AUTHOR, $attributes);
    }
}
