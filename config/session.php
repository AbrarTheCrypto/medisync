<?php

// Only what is different from Laravel's own settings. Everything else comes from .env (SESSION_...).
return [
    'driver' => env('SESSION_DRIVER', 'file'),
    'serialization' => 'json',                              // plain data only, never PHP objects
];
