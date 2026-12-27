<?php

return [

    'enabled' => env('DEPLOY_ENABLED', true),

    'public_path' => env(
        'DEPLOY_PUBLIC_PATH',
        '../public_html'
    ),

    'storage' => [
        'enabled' => env(
            'DEPLOY_CREATE_SYMLINK',
            true
        ),

        'link_name' => env(
            'DEPLOY_SYMLINK_NAME',
            'storage'
        ),
    ],

];
