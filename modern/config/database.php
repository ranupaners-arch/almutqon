<?php

return [
    'default' => 'pgsql',
    'connections' => [
        'pgsql' => [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'almutqon'),
            'username' => env('DB_USERNAME', 'almutqon'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
            'timezone' => 'Asia/Jakarta',
            'options' => [PDO::ATTR_EMULATE_PREPARES => false],
        ],
    ],
    // Existing SQL migrations remain owned by the legacy migration runner.
    // Do not use artisan migrate:fresh, db:wipe, or migrate:reset on this database.
    'migrations' => ['table' => 'laravel_migrations', 'update_date_on_publish' => true],
];
