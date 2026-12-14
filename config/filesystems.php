<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/') . '/storage',
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
 'url' => rtrim((string) env('STORAGE_PUBLIC_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/') . '/api/storage'), '/'),
            'visibility' => 'public',
            'throw' => true,
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
