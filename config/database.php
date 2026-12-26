<?php

// Only what is different from Laravel's own settings. Which database is used is written in .env (DB_CONNECTION).
$server = [
    'url' => env('DB_URL'),                                 // or everything in one line
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'timezone' => '+06:00',                                 // Dhaka, whatever the clock of the server says
    'strict' => true,                                       // a value that does not fit is an error, it is never cut off
    'mask_bindings_in_exception_messages' => true,          // an error in the log never shows health data
];

return [
    'connections' => [
        'mysql' => ['driver' => 'mysql', ...$server],
        'mariadb' => ['driver' => 'mariadb', ...$server],
    ],
];
