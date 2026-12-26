<?php

// Set TRUSTED_PROXIES only when the site is behind a proxy.
// Without it, visitors could fake their address and get around the rate limits.
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
