<?php

namespace App\Modules\Access\Database\Seeders;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use Illuminate\Database\Seeder;

class AccessSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = [];

        foreach ((array) config('cms.permissions', []) as $group => $names) {
            foreach ((array) $names as $name) {
                $permission = Permission::query()->updateOrCreate(
                    ['name' => $name],
                    ['group' => $group],
                );

                $permissionIds[$name] = $permission->getKey();
            }
        }

        $roles = [
            Role::SUPER_ADMIN => [
                'name' => 'Super Admin',
                'description' => 'Full system access.',
                'permissions' => array_keys($permissionIds),
            ],
            Role::ADMINISTRATOR => [
                'name' => 'Administrator',
                'description' => 'CMS administration without access management.',
                'permissions' => [
                    'dashboard.view',
                    'users.view', 'users.create', 'users.update', 'users.delete',
                    'posts.view', 'posts.create', 'posts.update', 'posts.delete', 'posts.publish',
                    'pages.view', 'pages.create', 'pages.update', 'pages.delete',
                    'media.view', 'media.upload', 'media.delete',
                    'categories.view', 'categories.create', 'categories.update', 'categories.delete',
                    'tags.view', 'tags.create', 'tags.update', 'tags.delete',
                    'navigation.view', 'navigation.manage',
                    'settings.view', 'settings.update',
                    'seo.view', 'seo.update',
                    'themes.view', 'themes.install', 'themes.preview', 'themes.activate',
                    'themes.update', 'themes.export', 'themes.delete', 'themes.restore',
                    'themes.customize', 'themes.publish',
                ],
            ],
            Role::EDITOR => [
                'name' => 'Editor',
                'description' => 'Content management across the website.',
                'permissions' => [
                    'dashboard.view',
                    'posts.view', 'posts.create', 'posts.update', 'posts.delete', 'posts.publish',
                    'pages.view', 'pages.create', 'pages.update', 'pages.delete',
                    'media.view', 'media.upload', 'media.delete',
                    'categories.view', 'categories.create', 'categories.update', 'categories.delete',
                    'tags.view', 'tags.create', 'tags.update', 'tags.delete',
                    'navigation.view',
                ],
            ],
            Role::AUTHOR => [
                'name' => 'Author',
                'description' => 'Own content management.',
                'permissions' => [
                    'dashboard.view',
                    'posts.view', 'posts.create', 'posts.update', 'posts.delete',
                    'media.view', 'media.upload',
                    'categories.view', 'tags.view',
                ],
            ],
        ];

        foreach ($roles as $slug => $definition) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $definition['name'], 'description' => $definition['description']],
            );

            $ids = array_values(array_filter(array_map(
                fn (string $name): ?int => $permissionIds[$name] ?? null,
                $definition['permissions'],
            )));

            $role->permissions()->sync($ids);
        }
    }
}
