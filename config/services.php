<?php

return [
    // "Continue with Google". Both come from https://console.cloud.google.com/auth/clients. Without them the button is not shown.
    'google' => [
        'id' => env('GOOGLE_CLIENT_ID'),
        'secret' => env('GOOGLE_CLIENT_SECRET'),
    ],
];
