<?php

// Only what is different from Laravel's own settings. Everything else comes from .env.
return [
    'timezone' => 'Asia/Dhaka',
    'locale' => env('APP_LOCALE', 'bn'),

    // The practice rooms: try the app as son, father, doctor and admin without an account. Off on the live site, there everybody opens an account.
    'demo' => (bool) env('DEMO_ROOMS', env('APP_ENV') !== 'production'),
];
