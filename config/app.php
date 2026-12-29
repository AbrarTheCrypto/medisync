<?php

// Only what is different from Laravel's own settings. Everything else comes from .env.
return [
    'timezone' => 'Asia/Dhaka',
    'locale' => env('APP_LOCALE', 'bn'),

    // The practice rooms: try the app as son, father, doctor and admin without an account. Off on the live site, there everybody opens an account.
    'demo' => (bool) env('DEMO_ROOMS', env('APP_ENV') !== 'production'),

    // The admin of the live site also types a code from his phone (Support/SecondKey).
    'second_key' => (bool) env('SECOND_KEY', env('APP_ENV') === 'production'),
    // Where "Write to us" goes. Empty: the page is not there.
    'support' => env('SUPPORT_EMAIL'),
    // Three invented doctors who are answered for by the app. False, and "php artisan doctors:sample" removes them.
    'sample_doctors' => (bool) env('SAMPLE_DOCTORS', true),
];
