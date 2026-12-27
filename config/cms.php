<?php

return [

    'version' => '1.0.0',

    'theme' => env('CMS_ACTIVE_THEME', 'default'),

    'themes' => [
        'spec_version' => '1.1',
        'schema_version' => '1.0',
        'max_backups' => 5,
        'paths' => [
            'installed' => storage_path('app/themes'),
            'bundled' => resource_path('views/themes'),
            'public' => public_path('themes'),
            'backups' => storage_path('app/theme-backups'),
            'staging' => storage_path('app/theme-staging'),
        ],
        'limits' => [
            'max_zip_bytes' => 26214400,
            'max_upload_kb' => 25600,
            'max_files' => 2000,
            'max_file_bytes' => 20971520,
            'max_total_bytes' => 104857600,
            'max_compression_ratio' => 1000,
            'preview_ttl_minutes' => 30,
        ],
    ],

    'reserved_slugs' => [
        'admin',
        'blog',
        'category',
        'storage',
        'up',
    ],

    'permissions' => [
        'Dashboard' => [
            'dashboard.view',
        ],
        'Users' => [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
        ],
        'Access' => [
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
        ],
        'Content' => [
            'posts.view',
            'posts.create',
            'posts.update',
            'posts.delete',
            'posts.publish',
            'pages.view',
            'pages.create',
            'pages.update',
            'pages.delete',
        ],
        'Media' => [
            'media.view',
            'media.upload',
            'media.delete',
        ],
        'Taxonomy' => [
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'tags.view',
            'tags.create',
            'tags.update',
            'tags.delete',
        ],
        'Navigation' => [
            'navigation.view',
            'navigation.manage',
        ],
        'Settings' => [
            'settings.view',
            'settings.update',
        ],
        'SEO' => [
            'seo.view',
            'seo.update',
        ],
        'Appearance' => [
            'themes.view',
            'themes.install',
            'themes.preview',
            'themes.activate',
            'themes.update',
            'themes.export',
            'themes.delete',
            'themes.restore',
            'themes.customize',
            'themes.publish',
        ],
    ],

    'admin' => [
        'email' => env('CMS_ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('CMS_ADMIN_PASSWORD', 'password'),
    ],

];
