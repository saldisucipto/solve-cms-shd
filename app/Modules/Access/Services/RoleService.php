<?php

namespace App\Modules\Access\Services;

use App\Modules\Access\Models\Role;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleService
{
    public function create(array $data): Role
    {
        $role = Role::query()->create([
            'name' => $data['name'],
            'slug' => $this->resolveSlug($data),
            'description' => $data['description'] ?? null,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        return $role;
    }

    public function update(Role $role, array $data): Role
    {
        $slug = $this->resolveSlug($data, $role);

        if ($role->slug === Role::SUPER_ADMIN && $slug !== Role::SUPER_ADMIN) {
            throw ValidationException::withMessages([
                'slug' => 'The Super Admin role slug cannot be changed.',
            ]);
        }

        $role->update([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        return $role->refresh();
    }

    public function delete(Role $role): void
    {
        if ($role->slug === Role::SUPER_ADMIN) {
            throw ValidationException::withMessages([
                'role' => 'The Super Admin role cannot be deleted.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Reassign the users of this role before deleting it.',
            ]);
        }

        $role->delete();
    }

    private function resolveSlug(array $data, ?Role $role = null): string
    {
        $input = trim((string) ($data['slug'] ?? ''));

        if ($input !== '') {
            $slug = Str::slug($input);
        } elseif ($role !== null) {
            return $role->slug;
        } else {
            $slug = Str::slug((string) ($data['name'] ?? ''));
        }

        if ($slug === '') {
            throw ValidationException::withMessages([
                'slug' => 'The role slug is required.',
            ]);
        }

        $query = Role::query()->where('slug', $slug);

        if ($role !== null) {
            $query->whereKeyNot($role->getKey());
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'slug' => 'The role slug has already been taken.',
            ]);
        }

        return $slug;
    }
}
