<?php

namespace App\Modules\Users\Services;

use App\Modules\Access\Models\Role;
use App\Modules\Users\Models\User;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function create(array $data): User
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $user->roles()->sync($data['role_ids'] ?? []);

        return $user;
    }

    public function update(User $user, array $data, User $actor): User
    {
        if ($actor->is($user) && array_key_exists('is_active', $data) && ! $data['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        if (array_key_exists('is_active', $data)) {
            $attributes['is_active'] = (bool) $data['is_active'];
        }

        $user->fill($attributes);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        if (array_key_exists('role_ids', $data)) {
            $this->syncRoles($user, $this->normalizeIds($data['role_ids'] ?? []), $actor);
        }

        return $user;
    }

    public function delete(User $user, User $actor): void
    {
        if ($actor->is($user)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        if ($this->isLastSuperAdmin($user)) {
            throw ValidationException::withMessages([
                'user' => 'The last Super Admin cannot be deleted.',
            ]);
        }

        $user->delete();
    }

    private function syncRoles(User $user, array $roleIds, User $actor): void
    {
        $current = $user->roles()->pluck('roles.id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
        $target = collect($roleIds)->unique()->sort()->values()->all();

        if ($actor->is($user) && $current !== $target) {
            throw ValidationException::withMessages([
                'role_ids' => 'You cannot change your own roles.',
            ]);
        }

        if ($this->removesLastSuperAdmin($user, $target)) {
            throw ValidationException::withMessages([
                'role_ids' => 'The last Super Admin must keep the Super Admin role.',
            ]);
        }

        $user->roles()->sync($target);
    }

    private function removesLastSuperAdmin(User $user, array $roleIds): bool
    {
        if (! $user->hasRole(Role::SUPER_ADMIN)) {
            return false;
        }

        $superAdminRoleId = Role::query()->where('slug', Role::SUPER_ADMIN)->value('id');

        if ($superAdminRoleId !== null && in_array((int) $superAdminRoleId, $roleIds, true)) {
            return false;
        }

        return $this->superAdminCount() <= 1;
    }

    private function isLastSuperAdmin(User $user): bool
    {
        return $user->hasRole(Role::SUPER_ADMIN) && $this->superAdminCount() <= 1;
    }

    private function superAdminCount(): int
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('slug', Role::SUPER_ADMIN))
            ->count();
    }

    private function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_map('intval', $ids)));
    }
}
