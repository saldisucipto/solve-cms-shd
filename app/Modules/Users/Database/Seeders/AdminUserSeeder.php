<?php

namespace App\Modules\Users\Database\Seeders;

use App\Modules\Access\Models\Role;
use App\Modules\Users\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('cms.admin.email');
        $password = (string) config('cms.admin.password');

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'password' => $password,
                'is_active' => true,
            ],
        );

        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->first();

        if ($role !== null && ! $user->roles()->whereKey($role->getKey())->exists()) {
            $user->roles()->attach($role);
        }

        $this->command?->warn('Seeded administrator: '.$email.'. Change the password after the first login.');
    }
}
