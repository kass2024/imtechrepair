<?php

$publicUploadRoot = env('STORE_PUBLIC_UPLOAD_ROOT', storage_path('app/public'));

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'throw' => false],
        'public' => ['driver' => 'local', 'root' => $publicUploadRoot,
            'url' => env('APP_URL').'/storage', 'visibility' => 'public', 'throw' => false],
    ],
    'links' => [public_path('storage') => $publicUploadRoot],
];
